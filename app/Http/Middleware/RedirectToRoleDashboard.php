<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Auth\SessionService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectToRoleDashboard
{
    public function __construct(private SessionService $sessions) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()) {
            $account = User::with('role')->find($request->user()->getAuthIdentifier());
            if (! $account) {
                $this->sessions->logout($request);

                return $request->expectsJson()
                    ? response()->json(['message' => 'Please sign in again.'], 401)
                    : to_route('login');
            }

            Auth::guard('web')->setUser($account);

            if ($account->is_active) {
                if ($account->isAdmin() && $request->routeIs('dashboard', 'login', 'gpa.account.login')) {
                    return to_route('admin.dashboard');
                }
                if ($account->isMember() && $request->routeIs('dashboard', 'login', 'gpa.account.login')) {
                    return to_route('gpa.account.dashboard');
                }
                if (! $account->isMember() && $request->routeIs('gpa.account.dashboard', 'gpa.account.programs', 'gpa.account.services')) {
                    return to_route('dashboard');
                }
            }
        }

        $response = $next($request);
        if ($response instanceof RedirectResponse && Auth::check()
            && $request->routeIs('login.store', 'google.callback', 'gpa.account.authenticate', 'admin.login.store')) {
            $account = Auth::user()->fresh('role');
            if ($account?->is_active) {
                Auth::guard('web')->setUser($account);

                if ($account->isAdmin()) {
                    return to_route('admin.dashboard');
                }

                if ($account->isMember()) {
                    $destination = strtok($response->getTargetUrl(), '?');
                    $isServiceRegistration = preg_match('#^'.preg_quote(url('/service-registration'), '#').'/[0-9]+$#', $destination) === 1;
                    if ($isServiceRegistration || in_array($destination, [route('gpa.program-registration.create'), route('gpa.travel.start'), route('gpa.travel.create'), route('gpa.travel.progress'), route('gpa.travel.review'), route('gpa.account.programs'), route('gpa.account.services'), route('gpa.account.work-travel')], true)) {
                        return $response;
                    }

                    return to_route('gpa.account.dashboard');
                }

                return $response;
            }
        }

        return $response;
    }
}
