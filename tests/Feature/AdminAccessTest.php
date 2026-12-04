<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('guests are sent to admin login for every administration entry point', function (string $route) {
    $this->get(route($route))->assertRedirectToRoute('admin.login');
})->with(['admin.dashboard', 'clients.index', 'contracts.index', 'forms.index', 'loans.index']);

test('admin login reuses the login design without public login options', function () {
    $this->get(route('admin.login'))->assertOk()->assertSeeText('Administrator login')
        ->assertSee('action="'.route('admin.login.store').'"', false)
        ->assertDontSeeText('Continue with Google')->assertDontSeeText('GPA Member')->assertDontSeeText('Client Login');
});

test('an active administrator can log in and open the existing admin dashboard', function () {
    $role = Role::query()->create(['code' => Role::ADMIN, 'name' => 'Admin']);
    $admin = User::factory()->for($role)->create(['password' => 'admin-password']);

    $this->post(route('admin.login.store'), ['email' => strtoupper($admin->email), 'password' => 'admin-password'])
        ->assertRedirectToRoute('admin.dashboard');

    $this->assertAuthenticatedAs($admin);
    $this->get(route('admin.dashboard'))->assertOk()->assertViewIs('admin.dashboard');
    $this->get(route('dashboard'))->assertRedirectToRoute('admin.dashboard');
    $this->getJson(route('dashboard'))->assertRedirectToRoute('admin.dashboard');
    $this->post(route('admin.logout'))->assertRedirectToRoute('admin.login');
    $this->assertGuest();
});

test('nonadmins cannot authenticate through admin login or access admin routes', function (string $code) {
    $role = Role::query()->create(['code' => $code, 'name' => ucfirst($code)]);
    $user = User::factory()->for($role)->create(['password' => 'account-password']);

    $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'account-password'])->assertSessionHasErrors('email');
    $this->assertGuest();
    $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
    $this->get(route('clients.index'))->assertForbidden();
    $this->get(route('contracts.index'))->assertForbidden();
    $this->get(route('forms.index'))->assertForbidden();
    $this->get(route('loans.index'))->assertForbidden();
    $this->post(route('clients.store'), [])->assertForbidden();
    $this->post(route('contracts.store'), [])->assertForbidden();
    $this->post(route('forms.store'), [])->assertForbidden();
    $this->post(route('forms.option-sources'), [])->assertForbidden();
})->with([Role::AGENCY, Role::STAFF, Role::MEMBER]);

test('admin middleware rejects a role revoked in the database during the session', function () {
    $role = Role::query()->create(['code' => Role::ADMIN, 'name' => 'Admin']);
    $admin = User::factory()->for($role)->create();
    $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    DB::table('users')->where('id', $admin->id)->update(['role_id' => null]);

    $this->get(route('admin.dashboard'))->assertForbidden();
});

test('incorrect passwords and inactive administrators cannot sign in', function (string $kind) {
    $role = Role::query()->create(['code' => Role::ADMIN, 'name' => 'Admin']);
    $admin = User::factory()->for($role)->create(['password' => 'admin-password', 'is_active' => $kind !== 'inactive']);

    $this->post(route('admin.login.store'), ['email' => $admin->email, 'password' => $kind === 'password' ? 'wrong-password' : 'admin-password'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();
})->with(['password', 'inactive']);

test('legacy administration paths no longer expose any admin screens', function (string $path) {
    $this->get($path)->assertNotFound();
})->with(['/dashboard/clients', '/dashboard/contracts', '/dashboard/forms', '/loan-review', '/dashboard/loan-applications']);

test('admin APIs return unauthorized for guests', function () {
    $this->getJson(route('forms.index'))->assertUnauthorized();
});

test('admin login limits repeated failed attempts', function () {
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('admin.login.store'), ['email' => 'unknown-admin@example.com', 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email');
    }

    $this->post(route('admin.login.store'), ['email' => 'unknown-admin@example.com', 'password' => 'wrong-password'])
        ->assertSessionHasErrors(['email' => 'Too many sign-in attempts. Please try again later.']);
    $this->assertGuest();
});
