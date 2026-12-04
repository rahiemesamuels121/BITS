<?php

namespace App\Http\Middleware;

use App\Services\Auth\SessionService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureClientSessionIsValid
{
    public function __construct(private SessionService $sessions) {}

    public function handle(Request $request, Closure $next): Response
    {
        $clientGuard = Auth::guard('client');
        $client = $clientGuard->user();
        if ($client || ($request->session()->has('auth.client_fingerprint') || $request->session()->has('auth.client_password'))) {
            $client = $client?->fresh();
            $linkedAccount = $client?->user;
            $fingerprint = $request->session()->get('auth.client_fingerprint');
            $passwordChanged = is_string($fingerprint) && $client && ! hash_equals($fingerprint, $client->sessionFingerprint());
            if (! $client || ! $client->status || ! $linkedAccount?->is_active
                || ! $linkedAccount->usesClientDashboard() || $linkedAccount->isMember() || $passwordChanged
                || ($request->user() && (int) $client->user_id !== (int) $request->user()->id)) {
                $this->sessions->logout($request);

                return $request->expectsJson()
                    ? response()->json(['message' => 'This client account is unavailable. Contact your administrator.'], 401)
                    : to_route('login', ['portal' => 'client'])->withErrors(['email' => 'This client account is unavailable. Contact your administrator.']);
            }

            if (! $request->user()) {
                Auth::guard('web')->login($linkedAccount);
            }
            $request->session()->put('auth.client_fingerprint', $client->sessionFingerprint());
            $request->session()->forget('auth.client_password');
        }

        return $next($request);
    }
}
