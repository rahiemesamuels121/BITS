<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureClientSessionIsValid;
use App\Http\Middleware\RedirectToRoleDashboard;
use App\Http\Middleware\RequireAdmin;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn (Request $request) => $request->routeIs('loans.apply', 'loans.store')
            ? route('login', ['from' => 'loan'])
            : route('login'));
        $middleware->append(SecurityHeaders::class);
        $middleware->prependToPriorityList(SubstituteBindings::class, RequireAdmin::class);
        $middleware->web(append: [EnsureClientSessionIsValid::class, RedirectToRoleDashboard::class, EnsureAccountIsActive::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
