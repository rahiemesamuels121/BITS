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
            return $request->expectsJson()
                ? response()->json(['message' => 'Please log in to your member account.'], 401)
                : redirect()->guest(route('gpa.account.login'));
        }
        abort_unless($request->user()->is_active && $request->user()->isMember(), 403);

        return $next($request);
    }
}
