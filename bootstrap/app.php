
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
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {

        // Register middleware aliases
        $middleware->alias([
            'restrict.ip' => RestrictByIPRange::class,
            'role' => EnsureRole::class,
        ]);

        // Global middleware
        $middleware->append(ObfuscatedRouteMiddleware::class);
        $middleware->append(SecurityHeaders::class);

        // Redirect guests to landing page
        $middleware->redirectGuestsTo('/');

    })
    ->withExceptions(function (Exceptions $exceptions) {

        // Handle expired sessions (419 Page Expired)
        $exceptions->respond(function ($response, $exception, $request) {

            if ($response->getStatusCode() === 419) {

                return redirect('/')
                    ->with('warning', 'Your session has expired. Please refresh the page and try again.');

            }

            return $response;
        });

    })->create();
