<?php

use App\Models\User;
use App\Services\Auth\GpaSession;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);

test('GPA sign-in resumes its intended program page and keeps the BITS identity', function () {
    $bitsUser = User::factory()->make(['id' => 15]);
    $this->actingAs($bitsUser);
    Http::preventStrayRequests();
    Http::fake([
        'https://api.ourgpa.com/Auth/login' => Http::response(['success' => true, 'data' => [
            'userId' => 42,
            'firstName' => 'Jordan',
            'lastName' => 'Smith',
            'role' => '2',
            'jwt' => 'gpa-token',
        ]]),
    ]);

    $registration = route('gpa.program-registration.create', ['program' => 8]);
    $this->get($registration)->assertRedirectToRoute('gpa.account.login');
    $this->post(route('gpa.account.authenticate'), ['username' => 'jordan@example.com', 'password' => 'member-password'])
        ->assertRedirect($registration)
        ->assertSessionHas('gpa.account.name', 'Jordan Smith');

    $this->assertAuthenticatedAs($bitsUser);
    expect(session('gpa.token'))->not->toBe('gpa-token');
    expect(app(GpaSession::class)->token())->toBe('gpa-token');

    Http::assertSent(fn (Request $request) => $request['username'] === 'jordan@example.com'
        && $request['password'] === 'member-password');
});

test('GPA signup sends the selected account type and supplied organisation details', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://api.ourgpa.com/Auth/register' => Http::response(['success' => true]),
    ]);

    $this->post(route('gpa.account.store'), [
        'roleId' => 1,
        'firstname' => 'Jordan',
        'lastname' => 'Smith',
        'organization' => 'Caribbean Youth Group',
        'email' => 'jordan@example.com',
        'telephone' => '555-0100',
        'address' => 'Kingston',
        'password' => 'member-password',
    ])->assertRedirectToRoute('home');

    Http::assertSent(fn (Request $request) => $request['roleId'] === 1
        && $request['organization'] === 'Caribbean Youth Group'
        && $request['email'] === 'jordan@example.com');
});

test('the dashboard lists only upcoming programs for GPA members', function () {
    $this->travelTo(now()->setDate(2026, 12, 1));
    app(GpaSession::class)->start(42, 'Jordan Smith', '2', 'gpa-member-token');
    Http::preventStrayRequests();
    Http::fake([
        'https://api.ourgpa.com/Program/getAllPrograms' => Http::response(['data' => [
            ['programid' => 8, 'programName' => 'Regional Training', 'programDate' => '2027-02-15'],
            ['programid' => 9, 'programName' => 'Past Training', 'programDate' => '2026-03-20'],
        ]]),
    ]);

    $this->get(route('gpa.account.dashboard'))->assertOk()
        ->assertSeeText('Hello, Jordan Smith')
        ->assertSeeText('1 upcoming programmes')
        ->assertSeeText('Regional Training')
        ->assertDontSeeText('Past Training');

    Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer gpa-member-token'));
});

test('GPA sign-out ends its session without signing out a BITS user', function () {
    $user = User::factory()->make(['id' => 15]);
    $this->actingAs($user);
    app(GpaSession::class)->start(42, 'Jordan Smith', '2', 'gpa-member-token');

    $this->post(route('gpa.account.logout'))->assertRedirectToRoute('home')
        ->assertSessionMissing('gpa.account')
        ->assertSessionMissing('gpa.token');

    $this->assertAuthenticatedAs($user);
});
