<?php

namespace App\Http\Middleware;

use App\Services\Auth\GpaSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireGpaAccount
{
    public function __construct(private GpaSession $session) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $account = $this->session->current();
        if ($account === null || $this->session->token() === null) {
            $this->session->forget();
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Please log in to your GPA Caribbean account to continue.'], 401);
            }

            if ($request->isMethod('GET') && $request->routeIs('gpa.travel.start', 'gpa.travel.progress', 'gpa.travel.review', 'gpa.program-registration.create')) {
                $request->session()->put('gpa.intended', [
                    'name' => $request->route()->getName(),
                    'parameters' => $request->only('program'),
                ]);
            }

            return to_route('gpa.account.login');
        }

        abort_if($roles !== [] && ! in_array($account['role'], $roles, true), 403);

        return $next($request);
    }
}
