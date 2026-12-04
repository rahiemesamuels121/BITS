<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Administrator sign-in is required.'], 401)
                : redirect()->guest(route('admin.login'));
        }

        $account = User::with('role')->find($request->user()->getAuthIdentifier());
        abort_unless($account?->isAdmin(), 403);

        return $next($request);
    }
}
