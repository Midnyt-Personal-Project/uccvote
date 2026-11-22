<?php

use Illuminate\Foundation\Application;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\RestrictByIPRange;
use App\Http\Middleware\ObfuscatedRouteMiddleware;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php', // served under /api, no session or CSRF
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
          // Register the IP range middleware here
          $middleware->alias([
            'restrict.ip' => RestrictByIPRange::class,
            'role' => EnsureRole::class,
        ]);

        $middleware->append(ObfuscatedRouteMiddleware::class);
        $middleware->append(SecurityHeaders::class);

        // Logged-in staff hitting a guest-only page, and guests hitting a protected one.
        $middleware->redirectGuestsTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
