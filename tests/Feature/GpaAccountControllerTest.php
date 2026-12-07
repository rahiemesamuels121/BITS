<?php

use App\Models\Program;
use App\Models\ProgramRegistration;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('member sign-in queries the users table and routes members to their dashboard', function () {
    $user = User::factory()->for(Role::member())->create(['email' => 'jordan@example.com', 'password' => 'member-password']);
    Http::preventStrayRequests();

    $this->post(route('gpa.account.authenticate'), ['username' => $user->email, 'password' => 'member-password'])->assertRedirectToRoute('gpa.account.dashboard');

    $this->assertAuthenticatedAs($user);
    Http::assertNothingSent();
});

test('signup saves the selected account type and supplied organisation details locally', function () {
    Http::preventStrayRequests();
    $this->seed(RoleSeeder::class);
    Role::member();
    $this->post(route('gpa.account.store'), ['roleId' => 1, 'firstname' => 'Jordan', 'lastname' => 'Smith', 'organization' => 'Caribbean Youth Group', 'email' => 'jordan@example.com', 'telephone' => '555-0100', 'address' => 'Kingston', 'password' => 'member-password'])->assertRedirectToRoute('login');

    $user = User::sole();
    expect($user->organization)->toBe('Caribbean Youth Group');
    expect($user->role->code)->toBe(Role::MEMBER);
    Http::assertNothingSent();
});

test('the dashboard lists only upcoming registered programmes for members', function () {
    $this->travelTo(now()->setDate(2026, 12, 1));
    $user = User::factory()->for(Role::member())->create();
    $upcoming = Program::factory()->create(['name' => 'Regional Training', 'starts_at' => '2027-02-15']);
    $past = Program::factory()->create(['name' => 'Past Training', 'starts_at' => '2026-03-20']);
    ProgramRegistration::factory()->for($user, 'user')->for($upcoming)->create();
    ProgramRegistration::factory()->for($user, 'user')->for($past)->create();

    $this->actingAs($user)->get(route('gpa.account.dashboard'))->assertOk()->assertSeeText('Hello, '.$user->name)
        ->assertViewHas('programs', fn ($programs) => $programs->pluck('programid')->all() === [$upcoming->id]);
});

test('member sign-out ends the local authenticated session', function () {
    $user = User::factory()->for(Role::member())->create();
    $this->actingAs($user)->post(route('gpa.account.logout'))->assertRedirectToRoute('home');
    $this->assertGuest();
});

test('members can browse upcoming and previous registered programmes in date order', function () {
    $this->travelTo(now()->setDate(2026, 12, 1));
    $user = User::factory()->for(Role::member())->create();
    foreach ([['Later Training', '2027-02-15'], ['Older Training', '2026-03-20'], ['Today Training', '2026-12-01'], ['Recent Training', '2026-11-30']] as [$name, $date]) {
        $program = Program::factory()->create(['name' => $name, 'starts_at' => $date]);
        ProgramRegistration::factory()->for($user, 'user')->for($program)->create();
    }

    $this->actingAs($user)->get(route('gpa.account.programs'))->assertOk()
        ->assertSeeTextInOrder(['Upcoming programmes', 'Today Training', 'Later Training', 'Previous programmes', 'Recent Training', 'Older Training']);
});

test('the member programmes page shows helpful empty states', function () {
    $user = User::factory()->for(Role::member())->create();
    $this->actingAs($user)->get(route('gpa.account.programs'))->assertOk()->assertSeeText('No upcoming programmes')->assertSeeText('No previous programmes');
});

test('member programmes require a signed-in member account', function () {
    $this->get(route('gpa.account.programs'))->assertRedirectToRoute('gpa.account.login');
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('gpa.account.programs'))->assertRedirectToRoute('dashboard');
});

test('expired legacy API sessions cannot authenticate members', function () {
    $this->withSession(['gpa.account' => ['id' => 42, 'role' => '2', 'name' => 'Old session', 'expires_at' => 0], 'gpa.token' => 'expired'])
        ->get(route('gpa.account.programs'))->assertRedirectToRoute('gpa.account.login');
});

test('member pages remain available without any external HTTP service', function () {
    Http::preventStrayRequests();
    $user = User::factory()->for(Role::member())->create();
    $this->actingAs($user)->get(route('gpa.account.dashboard'))->assertOk();
    $this->get(route('gpa.account.programs'))->assertOk();
    Http::assertNothingSent();
});

test('member sign-in does not use an external service for an unknown database user', function () {
    Http::preventStrayRequests();
    $this->post(route('gpa.account.authenticate'), ['username' => 'unknown@example.com', 'password' => 'member-password'])->assertSessionHasErrors('email');
    $this->assertGuest();
    Http::assertNothingSent();
});

test('member analytics count their registered programmes without claiming completion', function () {
    $this->travelTo(now()->setDate(2026, 12, 1));
    $user = User::factory()->for(Role::member())->create();
    foreach (['2027-02-15', '2026-03-20', '2026-12-01'] as $date) {
        $program = Program::factory()->create(['starts_at' => $date]);
        ProgramRegistration::factory()->for($user, 'user')->for($program)->create();
    }

    $this->actingAs($user)->get(route('gpa.account.dashboard'))->assertOk()
        ->assertSeeText('Your registered programmes scheduled for today or later.')
        ->assertViewHas('programs', fn ($programs) => $programs->count() === 2)
        ->assertViewHas('previousPrograms', fn ($programs) => $programs->count() === 1);
});
