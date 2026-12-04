<?php

namespace App\Services\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UserLoginService
{
    public function authenticate(string $email, string $password, bool $remember, ?string $ip): void
    {
        $throttleKey = 'login:'.hash('sha256', Str::lower($email).'|'.$ip);
        $email = Str::lower($email);

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Too many sign-in attempts. Please try again in '.RateLimiter::availableIn($throttleKey).' seconds.',
            ]);
        }

        if (! Auth::guard('web')->attempt([
            'email' => $email,
            'password' => $password,
            'is_active' => true,
        ], $remember)) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        RateLimiter::clear($throttleKey);
    }
}
