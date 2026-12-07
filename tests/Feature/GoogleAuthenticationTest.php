<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    config(['services.google' => [
        'client_id' => 'example-client',
        'client_secret' => 'example-secret',
        'redirect' => route('google.callback'),
    ]]);
    Http::preventStrayRequests();
});

function fakeGoogleIdentity(bool $verified = true): void
{
    Http::fake([
        'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'example-token']),
        'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
            'sub' => 'google-subject-123', 'name' => 'Alex Example', 'email' => 'alex@example.org', 'email_verified' => $verified,
        ]),
    ]);
}

function googleCallbackFor(TestCase $test, array $start = []): string
{
    $redirect = $test->get(route('google.redirect', $start))->headers->get('Location');
    parse_str(parse_url($redirect, PHP_URL_QUERY), $parameters);
    expect(parse_url($redirect, PHP_URL_HOST))->toBe('accounts.google.com');
    expect($parameters['redirect_uri'])->toBe(route('google.callback'));
    expect($parameters['code_challenge_method'])->toBe('S256');
    expect($parameters['code_challenge'])->toBe(rtrim(strtr(base64_encode(hash('sha256', session('google_oauth.verifier'), true)), '+/', '-_'), '='));

    return route('google.callback', ['state' => $parameters['state'], 'code' => 'example-code']);
}

test('a verified Google signup creates one member account and a later sign-in reuses it', function () {
    $this->seed(RoleSeeder::class);
    $memberRole = Role::member();
    fakeGoogleIdentity();
    $this->get(route('login'))->assertSeeText('Continue with Google');
    $this->get(route('login', ['portal' => 'client']))->assertDontSeeText('Continue with Google');
    $this->get(route('loans.apply'))->assertRedirect(route('login', ['from' => 'loan']));
    $this->get(route('loans.signup'))->assertSee(route('google.redirect', ['from' => 'loan']));
    $callback = googleCallbackFor($this, ['from' => 'loan']);
    $verifier = session('google_oauth.verifier');
    $this->get($callback)->assertRedirect(route('gpa.account.dashboard'));
    Http::assertSent(fn (ClientRequest $request) => $request->url() === 'https://oauth2.googleapis.com/token' && $request['code_verifier'] === $verifier);
    $user = User::sole();
    $this->assertAuthenticatedAs($user);
    expect($user->email)->toBe('alex@example.org');
    expect($user->role_id)->toBe(4);
    expect($user->email_verified_at)->not->toBeNull();
    $this->get(route('loans.index'))->assertForbidden();
    $this->get(route('forms.create'))->assertForbidden();

    $this->post(route('logout'));
    $this->get(route('login', ['from' => 'loan']))->assertDontSeeText('Continue with Google');
    $this->withSession(['url.intended' => route('dashboard')]);
    $this->get(googleCallbackFor($this, ['from' => 'loan']))->assertRedirect(route('gpa.account.dashboard'));
    $this->assertAuthenticatedAs($user);
    $this->assertDatabaseCount('users', 1);
});

test('starting Google sign-in from a different host preserves the loan destination', function () {
    $googleStart = 'http://localhost:8000/auth/google?from=loan';
    config(['services.google.redirect' => 'http://localhost:8000/auth/google/callback']);

    $this->get('http://127.0.0.1:8000/auth/google?from=loan')
        ->assertRedirect($googleStart)
        ->assertSessionMissing('google_oauth');
});

test('cancelling Google sign-up returns an applicant to the sign-up page', function () {
    googleCallbackFor($this, ['from' => 'loan']);
    $this->get(route('google.callback', ['state' => session('google_oauth.state'), 'error' => 'access_denied']))
        ->assertRedirect(route('loans.signup'))->assertSessionHasErrors('google');
    Http::assertNothingSent();
    $this->assertGuest();
});

test('Google sign-in requires the matching session and verified email', function () {
    $this->get(route('google.callback', ['state' => 'invalid', 'code' => 'example-code']))
        ->assertRedirect(route('login', ['portal' => 'client']))->assertSessionHasErrors('google');
    Http::assertNothingSent();
    fakeGoogleIdentity(false);
    $callback = googleCallbackFor($this);
    $this->get($callback)->assertSessionHasErrors('google')->assertSessionMissing('google_oauth');
    $this->get($callback)->assertSessionHasErrors('google');
    Http::assertSentCount(2);
    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
});

test('Google cannot claim an existing account by email or restore disabled access', function (string $kind) {
    $this->seed(RoleSeeder::class);
    Role::member();
    fakeGoogleIdentity();
    $user = User::factory()->create(['email' => 'alex@example.org']);
    if ($kind !== 'password') {
        $user->google_id = 'google-subject-123';
        $user->is_active = $kind !== 'inactive';
        $user->save();
        if ($kind === 'deleted') {
            $user->delete();
        }
    }
    $this->get(googleCallbackFor($this))->assertRedirect(route('login', ['portal' => 'client']))->assertSessionHasErrors('google');
    $this->assertGuest();
    $this->assertDatabaseCount('users', 1);
})->with(['password', 'inactive', 'deleted']);

test('unconfigured Google sign-up leaves password login available', function () {
    config(['services.google.client_secret' => null]);
    $this->get(route('login'))->assertOk()->assertSee('password')->assertDontSeeText('Continue with Google');
    $this->get(route('google.redirect'))->assertServiceUnavailable();
});

test('Google signup from the member login assigns the member role', function () {
    $this->seed(RoleSeeder::class);
    $memberRole = Role::member();
    fakeGoogleIdentity();

    $this->get(googleCallbackFor($this))->assertRedirect(route('gpa.account.dashboard'));

    $this->assertDatabaseHas('users', ['email' => 'alex@example.org', 'role_id' => $memberRole->id]);
    $this->assertAuthenticated();
});

test('returning Google users retain their assigned role', function () {
    $role = Role::query()->create(['code' => Role::STAFF, 'name' => 'Staff']);
    $user = User::factory()->for($role)->create(['email' => 'alex@example.org']);
    $user->forceFill(['google_id' => 'google-subject-123'])->save();
    fakeGoogleIdentity();

    $this->get(googleCallbackFor($this))->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->role_id)->toBe($role->id);
});
