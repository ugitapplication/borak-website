<?php

use App\Http\Middleware\CacheHeaders;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\HandleRedirects;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Security headers are applied to every response as defense in depth.
        $middleware->append(SecurityHeaders::class);

        // Public cache headers (Phase 4): short shared cache for published
        // public pages, no-store for preview/admin/API. Registered after
        // SecurityHeaders so it never interferes with it.
        $middleware->append(CacheHeaders::class);

        // Public URL redirects are resolved before routing: a retired path
        // usually has no route left to attach middleware to. Real routes
        // still win over a redirect (see HandleRedirects).
        $middleware->prepend(HandleRedirects::class);

        // Laravel's middleware priority sorting moves `Authenticate` (which
        // aborts with 403 for users that cannot access a panel) ahead of
        // middleware that is not in the priority list. Registering this check
        // before authentication guarantees deactivated accounts are logged out
        // and redirected to the login page instead of receiving a 403.
        $middleware->prependToPriorityList(
            before: AuthenticatesRequests::class,
            prepend: EnsureUserIsActive::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
