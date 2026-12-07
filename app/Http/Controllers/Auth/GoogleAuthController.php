<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GoogleAuthController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        $google = config('services.google');
        abort_unless($google['client_id'] && $google['client_secret'], 503, 'Google sign-in is unavailable.');

        // The callback must receive the same session cookie as the start of the flow.
        $callbackOrigin = Str::before($google['redirect'], parse_url($google['redirect'], PHP_URL_PATH));
        if ($callbackOrigin !== $request->getSchemeAndHttpHost()) {
            $params = $request->query('from') === 'loan' ? ['from' => 'loan'] : [];

            return redirect()->away($callbackOrigin.route('google.redirect', $params, false));
        }

        $state = Str::random(64);
        $verifier = Str::random(96);
        $request->session()->put('google_oauth', [
            'state' => $state,
            'verifier' => $verifier,
            'expires' => now()->addMinutes(10)->timestamp,
            'destination' => $request->query('from') === 'loan' ? 'loans.apply' : 'dashboard',
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => $google['client_id'],
            'redirect_uri' => $google['redirect'],
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ]));
    }

    public function callback(Request $request): RedirectResponse
    {
        $flow = $request->session()->pull('google_oauth');
        $retryRoute = ($flow['destination'] ?? null) === 'loans.apply' ? 'loans.signup' : 'login';
        $retryParameters = $retryRoute === 'login' ? ['portal' => 'client'] : [];
        $state = $request->query('state');
        $code = $request->query('code');
        if (! $flow || $flow['expires'] <= now()->timestamp || ! is_string($state)
            || ! hash_equals($flow['state'], $state) || ! is_string($code) || $code === '') {
            return to_route($retryRoute, $retryParameters)->withErrors(['google' => 'Google sign-in was interrupted. Please try again.']);
        }

        $google = config('services.google');
        try {
            $response = Http::asForm()->acceptJson()->withoutRedirecting()->timeout(10)->post('https://oauth2.googleapis.com/token', [
                'code' => $code,
                'client_id' => $google['client_id'],
                'client_secret' => $google['client_secret'],
                'redirect_uri' => $google['redirect'],
                'code_verifier' => $flow['verifier'],
                'grant_type' => 'authorization_code',
            ]);
            $token = $response->json('access_token');
            if (! $response->successful() || ! is_string($token) || $token === '') {
                return to_route($retryRoute, $retryParameters)->withErrors(['google' => 'Google could not complete sign-in. Please try again.']);
            }
            $profile = Http::withToken($token)->acceptJson()->withoutRedirecting()->timeout(10)
                ->get('https://openidconnect.googleapis.com/v1/userinfo');
        } catch (ConnectionException) {
            return to_route($retryRoute, $retryParameters)->withErrors(['google' => 'Google is temporarily unavailable. Please try again.']);
        }

        $subject = $profile->json('sub');
        $email = $profile->json('email');
        if (! $profile->successful() || ! is_string($subject) || $subject === '' || strlen($subject) > 255
            || $profile->json('email_verified') !== true || ! is_string($email) || strlen($email) > 254
            || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return to_route($retryRoute, $retryParameters)->withErrors(['google' => 'A verified Google email address is required.']);
        }

        $user = User::withTrashed()->where('google_id', $subject)->first();
        if (! $user) {
            $user = new User;
            $user->role()->associate(Role::signupMember());
            $name = $profile->json('name');
            $user->forceFill([
                'google_id' => $subject,
                'name' => is_string($name) && trim($name) !== '' ? mb_substr(trim($name), 0, 255) : $email,
                'email' => Str::lower($email),
                'email_verified_at' => now(),
                'password' => Str::random(64),
            ]);
            try {
                $user->save();
            } catch (UniqueConstraintViolationException) {
                $user = User::withTrashed()->where('google_id', $subject)->first();
                if (! $user) {
                    return to_route($retryRoute, $retryParameters)->withErrors(['google' => 'An account already uses this email. Use its existing sign-in method.']);
                }
            }
        }
        if ($user->trashed() || ! $user->is_active || $user->google_id !== $subject) {
            return to_route($retryRoute, $retryParameters)->withErrors(['google' => 'This account is unavailable. Contact your administrator.']);
        }

        Auth::login($user);
        $request->session()->regenerate();

        if ($flow['destination'] === 'loans.apply') {
            $request->session()->forget('url.intended');

            return to_route('loans.apply');
        }

        return redirect()->intended(route('dashboard'));
    }
}
