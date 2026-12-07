<?php

use App\Models\Role;
use App\Models\User;
use App\Services\Auth\GpaSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('a nonmember role assigned id four by the database does not grant member access', function () {
    foreach ([Role::AGENCY, Role::ADMIN, Role::APPLICANT] as $code) {
        Role::query()->create(['code' => $code, 'name' => ucfirst($code)]);
    }
    $staffRole = Role::query()->create(['code' => Role::STAFF, 'name' => 'Staff']);
    $staff = User::factory()->for($staffRole)->create();
    expect($staffRole->id)->toBe(4);

    $this->actingAs($staff)->get(route('gpa.account.dashboard'))->assertRedirectToRoute('dashboard');
    $this->get(route('gpa.travel.review'))->assertForbidden();

    expect(app(GpaSession::class)->current())->toBeNull();
});

test('database members reach the member dashboard through either password login form', function (string $route, string $emailField) {
    $role = Role::member();
    $user = User::factory()->for($role)->create(['password' => 'member-password']);
    Http::preventStrayRequests();

    $this->post(route($route), [$emailField => strtoupper($user->email), 'password' => 'member-password'])
        ->assertRedirectToRoute('gpa.account.dashboard');

    $this->assertAuthenticatedAs($user);
    $this->get(route('gpa.account.dashboard'))->assertOk()->assertSeeText('Hello, '.$user->name)
        ->assertSee(route('gpa.account.programs'))->assertDontSeeText('My contracts');
    Http::assertNothingSent();
})->with([
    'member login' => ['gpa.account.authenticate', 'username'],
    'client login' => ['login.store', 'email'],
]);

test('the middleware uses the latest database role when choosing the dashboard', function () {
    $user = User::factory()->create();
    $member = Role::member();
    $this->actingAs($user);
    DB::table('users')->where('id', $user->id)->update(['role_id' => $member->id]);

    $this->get(route('dashboard'))->assertRedirectToRoute('gpa.account.dashboard');
    $this->get(route('gpa.account.dashboard'))->assertOk()->assertViewIs('gpa.dashboard');

    DB::table('users')->where('id', $user->id)->update(['role_id' => null]);
    $this->get(route('gpa.account.dashboard'))->assertRedirectToRoute('dashboard');
});

test('local members can browse the database programme catalogue without an API token', function () {
    $role = Role::member();
    $user = User::factory()->for($role)->create();
    $category = DB::table('code_program_type')->insertGetId(['name' => 'Training']);
    DB::table('programs')->insert(['name' => 'Regional Training', 'description' => 'Practical skills.', 'code_program_type_id' => $category]);
    Http::preventStrayRequests();

    $this->actingAs($user)->get(route('gpa.account.programs'))->assertOk()
        ->assertSeeText('Regional Training')->assertSeeText('Practical skills.')
        ->assertSeeText('Upcoming programmes')->assertSeeText('Previous programmes');

    expect(app(GpaSession::class)->current())->toBe(['id' => $user->id, 'name' => $user->name, 'role' => (string) $role->id]);
    Http::assertNothingSent();
});

test('local members can sign out through the member dashboard', function () {
    $role = Role::member();
    $user = User::factory()->for($role)->create();

    $this->actingAs($user)->post(route('gpa.account.logout'))->assertRedirectToRoute('home');

    $this->assertGuest();
    $this->get(route('gpa.account.dashboard'))->assertRedirectToRoute('gpa.account.login');
});

test('local member login rejects an incorrect password without falling back to the API', function () {
    $role = Role::member();
    $user = User::factory()->for($role)->create(['password' => 'correct-password']);
    Http::preventStrayRequests();

    $this->post(route('gpa.account.authenticate'), ['username' => $user->email, 'password' => 'wrong-password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
    Http::assertNothingSent();
});

test('inactive and deleted database accounts cannot sign in through member login', function (string $status) {
    $role = Role::member();
    $user = User::factory()->for($role)->create(['password' => 'member-password', 'is_active' => $status !== 'inactive']);
    if ($status === 'deleted') {
        $user->delete();
    }
    Http::preventStrayRequests();

    $this->post(route('gpa.account.authenticate'), ['username' => $user->email, 'password' => 'member-password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
    Http::assertNothingSent();
})->with(['inactive', 'deleted']);

test('an account deleted during its session is signed out on the next request', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    DB::table('users')->where('id', $user->id)->update(['deleted_at' => now()]);

    $this->get(route('dashboard'))->assertRedirectToRoute('login');

    $this->assertGuest();
});

test('database nonmembers retain their correct dashboard after member-form login', function (string $code) {
    $role = Role::query()->create(['code' => $code, 'name' => ucfirst($code)]);
    $user = User::factory()->for($role)->create(['password' => 'account-password']);
    Http::preventStrayRequests();

    $this->post(route('gpa.account.authenticate'), ['username' => $user->email, 'password' => 'account-password'])
        ->assertRedirectToRoute($code === Role::ADMIN ? 'admin.dashboard' : 'dashboard');

    $this->get(route($code === Role::ADMIN ? 'admin.dashboard' : 'dashboard'))->assertOk()
        ->assertViewIs($code === Role::ADMIN ? 'admin.dashboard' : 'clients.dashboard');
    $this->get(route('gpa.account.dashboard'))->assertRedirectToRoute('dashboard');
    Http::assertNothingSent();
})->with([Role::AGENCY, Role::ADMIN, Role::STAFF]);

test('an account deactivated during its session cannot enter the member dashboard', function () {
    $role = Role::member();
    $user = User::factory()->for($role)->create();
    $this->actingAs($user);
    DB::table('users')->where('id', $user->id)->update(['is_active' => false]);

    $this->get(route('gpa.account.dashboard'))->assertRedirectToRoute('login')->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('member analytics show real catalogue totals and category shares', function () {
    $role = Role::member();
    $user = User::factory()->for($role)->create();
    $training = DB::table('code_program_type')->insertGetId(['name' => 'Training']);
    $mobility = DB::table('code_program_type')->insertGetId(['name' => 'Youth Mobility']);
    DB::table('programs')->insert([
        ['name' => 'Leadership', 'code_program_type_id' => $training],
        ['name' => 'Technical skills', 'code_program_type_id' => $training],
        ['name' => 'Travel education', 'code_program_type_id' => $mobility],
    ]);

    $this->actingAs($user)->get(route('gpa.account.dashboard'))->assertOk()
        ->assertSeeText('Your analytics overview')->assertSeeText('Programmes by category')
        ->assertSeeTextInOrder(['Available programmes', '3', 'Programme categories', '2'])
        ->assertSeeText('66.7%')->assertSeeText('33.3%')
        ->assertSeeText('Your registered programmes scheduled for today or later.')->assertDontSeeText('Completed programmes');
});

test('member analytics show a helpful empty state when the catalogue is empty', function () {
    $role = Role::member();
    $user = User::factory()->for($role)->create();

    $this->actingAs($user)->get(route('gpa.account.dashboard'))->assertOk()
        ->assertSeeText('No programme data yet.')->assertSeeText('Upcoming programmes');
});
