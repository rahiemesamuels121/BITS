<?php

use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\ClientSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('client login authenticates the clients table password and opens the linked client dashboard', function () {
    $user = User::factory()->create(['password' => 'different-user-password']);
    $client = Client::factory()->for($user)->create(['email' => 'client@example.com', 'password' => 'client-password-123']);

    $this->post(route('client.login.store'), ['email' => 'CLIENT@example.com', 'password' => 'client-password-123'])
        ->assertRedirectToRoute('dashboard');

    $this->assertAuthenticatedAs($client, 'client');
    $this->assertAuthenticatedAs($user, 'web');
    $this->get(route('dashboard'))->assertOk()->assertViewIs('clients.dashboard');
    expect($client->fresh()->last_login)->not->toBeNull();
});

test('client login rejects a users-table password even when the same email exists in both tables', function () {
    $user = User::factory()->create(['email' => 'shared@example.com', 'password' => 'user-password-123']);
    Client::factory()->for($user)->create(['email' => $user->email, 'password' => 'client-password-123']);

    $this->post(route('client.login.store'), ['email' => $user->email, 'password' => 'user-password-123'])
        ->assertSessionHasErrors('email');

    $this->assertGuest('client');
    $this->assertGuest('web');
});

test('member login uses only the users password when the email also belongs to a client', function () {
    $role = Role::query()->forceCreate(['id' => 4, 'code' => Role::MEMBER, 'name' => 'Member']);
    $user = User::factory()->for($role)->create(['password' => 'user-password-123']);
    Client::factory()->for(User::factory())->create(['email' => $user->email, 'password' => 'client-password-123']);
    Http::preventStrayRequests();

    $this->post(route('gpa.account.authenticate'), ['username' => $user->email, 'password' => 'client-password-123'])->assertSessionHasErrors('email');
    $this->assertGuest();
    $this->post(route('gpa.account.authenticate'), ['username' => $user->email, 'password' => 'user-password-123'])->assertRedirectToRoute('gpa.account.dashboard');
    $this->assertAuthenticatedAs($user);
    Http::assertNothingSent();
});

test('inactive or unlinked client credentials cannot sign in', function (string $kind) {
    $client = Client::factory()->create(['status' => $kind !== 'inactive']);
    if ($kind === 'unlinked') {
        $client->forceFill(['user_id' => null])->save();
    }

    $this->post(route('client.login.store'), ['email' => $client->email, 'password' => 'client-password-123'])->assertSessionHasErrors('email');

    $this->assertGuest('client');
    $this->assertGuest('web');
})->with(['inactive', 'unlinked']);

test('deactivating a client record revokes its existing session and logout clears both guards', function () {
    $client = Client::factory()->create();
    $this->post(route('client.login.store'), ['email' => $client->email, 'password' => 'client-password-123'])->assertRedirectToRoute('dashboard');
    DB::table('clients')->where('id', $client->id)->update(['status' => false]);

    $this->get(route('dashboard'))->assertRedirect(route('login', ['portal' => 'client']));

    $this->assertGuest('client');
    $this->assertGuest('web');
});

test('admin-created client credentials are saved hashed in clients and work for client login', function () {
    $adminRole = Role::query()->create(['code' => Role::ADMIN, 'name' => 'Admin']);
    $agency = Role::query()->create(['code' => Role::AGENCY, 'name' => 'Agency']);
    $admin = User::factory()->for($adminRole)->create();
    $this->actingAs($admin)->post(route('clients.store'), [
        'name' => 'Client Contact', 'email' => 'contact@example.com',
        'password' => 'client-password-123', 'password_confirmation' => 'client-password-123',
        'is_active' => true, 'role_id' => $agency->id,
    ])->assertRedirectToRoute('clients.index');
    $client = Client::query()->where('email', 'contact@example.com')->sole();
    expect(Hash::check('client-password-123', $client->password))->toBeTrue();
    $this->post(route('logout'));

    $this->post(route('client.login.store'), ['email' => $client->email, 'password' => 'client-password-123'])->assertRedirectToRoute('dashboard');

    $this->assertAuthenticatedAs($client, 'client');
});

test('existing agency credentials can be backfilled without duplicates or password changes', function () {
    $agency = Role::query()->create(['code' => Role::AGENCY, 'name' => 'Agency']);
    $user = User::factory()->for($agency)->create();

    $this->seed(ClientSeeder::class);
    $this->seed(ClientSeeder::class);

    $this->assertDatabaseCount('clients', 1);
    $this->assertDatabaseHas('clients', ['user_id' => $user->id, 'email' => $user->email, 'password' => $user->password]);
});

test('client login limits repeated attempts', function () {
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('client.login.store'), ['email' => 'unknown@example.com', 'password' => 'invalid'])
            ->assertSessionHasErrors('email');
    }

    $this->post(route('client.login.store'), ['email' => 'unknown@example.com', 'password' => 'invalid'])
        ->assertSessionHasErrors(['email' => 'Too many sign-in attempts. Please try again later.']);
    $this->assertGuest('client');
});

test('changing the clients-table password ends an existing client session', function () {
    $client = Client::factory()->create();
    $this->post(route('client.login.store'), ['email' => $client->email, 'password' => 'client-password-123'])->assertRedirectToRoute('dashboard');
    $client->password = 'new-client-password';
    $client->save();

    $this->get(route('dashboard'))->assertRedirect(route('login', ['portal' => 'client']));

    $this->assertGuest('client');
    $this->assertGuest('web');
});

test('signing out of the client dashboard clears both authentication guards', function () {
    $client = Client::factory()->create();
    $this->post(route('client.login.store'), ['email' => $client->email, 'password' => 'client-password-123'])->assertRedirectToRoute('dashboard');

    $this->post(route('logout'))->assertRedirectToRoute('home');

    $this->assertGuest('client');
    $this->assertGuest('web');
});
