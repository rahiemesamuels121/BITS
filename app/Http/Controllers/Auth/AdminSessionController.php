<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\SessionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminSessionController extends Controller
{
    public function create(Request $request): RedirectResponse|View
    {
        if ($request->user()) {
            abort_unless($request->user()->isAdmin(), 403);

            return to_route('admin.dashboard');
        }

        return view('auth.login', ['loginPortal' => 'admin']);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_if($request->user() && ! $request->user()->isAdmin(), 403);
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'password' => ['required', 'string', 'max:4096'],
            'remember' => ['sometimes', 'boolean'],
        ]);
        $email = Str::lower(trim($credentials['email']));
        $key = 'admin-login:'.hash('sha256', $email.'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Too many sign-in attempts. Please try again later.']);
        }

        if (! Auth::guard('web')->attemptWhen(
            ['email' => $email, 'password' => $credentials['password'], 'is_active' => true],
            fn (User $user): bool => $user->isAdmin(),
            $request->boolean('remember'),
        )) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages(['email' => 'These administrator credentials do not match our records.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->forget('url.intended');

        return to_route('admin.dashboard');
    }

    public function destroy(Request $request, SessionService $sessions): RedirectResponse
    {
        $sessions->logout($request);

        return to_route('admin.login');
    }
}
