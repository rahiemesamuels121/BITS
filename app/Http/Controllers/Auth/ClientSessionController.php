<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ClientSessionController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'password' => ['required', 'string', 'max:4096'],
            'remember' => ['sometimes', 'boolean'],
        ]);
        $email = Str::lower(trim($credentials['email']));
        $key = 'client-login:'.hash('sha256', $email.'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Too many sign-in attempts. Please try again later.']);
        }

        $guard = Auth::guard('client');
        if (! $guard->attempt(['email' => $email, 'password' => $credentials['password'], 'status' => true], $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages(['email' => 'These client credentials do not match our records.']);
        }

        $client = $guard->user();
        $account = $client->user;
        if (! $account || ! $account->is_active || ! $account->usesClientDashboard() || $account->isMember()) {
            $guard->logout();

            throw ValidationException::withMessages(['email' => 'This client account is unavailable. Contact your administrator.']);
        }

        RateLimiter::clear($key);
        Auth::guard('web')->login($account);
        $client->forceFill(['last_login' => now()])->save();
        $request->session()->regenerate();
        $request->session()->put('auth.client_fingerprint', $client->sessionFingerprint());
        $request->session()->forget('url.intended');

        return to_route('dashboard');
    }
}
