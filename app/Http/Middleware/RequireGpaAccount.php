<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireGpaAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
            $isServiceSignup = $request->routeIs('gpa.service-registration.*');
            $isProgrammeSignup = $request->routeIs('gpa.program-registration.*');
            $message = $isServiceSignup ? 'Please log in to sign up for this service.'
                : ($isProgrammeSignup ? 'Please log in to sign up for this programme.' : 'Please log in to your member account.');
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 401);
            }
            if ($isServiceSignup || $isProgrammeSignup) {
                $program = $request->query('program', $request->input('program_id'));
                $destination = $isServiceSignup
                    ? route('gpa.service-registration.create', $request->route('service'))
                    : route('gpa.program-registration.create', (is_string($program) || is_int($program)) && ctype_digit((string) $program) ? ['program' => $program] : []);
                $request->session()->put('url.intended', $destination);

                return to_route('gpa.account.login')->with('status', $message);
            }

            return redirect()->guest(route('gpa.account.login'))->with('status', $message);
        }
        abort_unless($request->user()->is_active && $request->user()->isMember(), 403);

        return $next($request);
    }
}
