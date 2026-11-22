<?php

namespace App\Providers;

use App\Models\RouteMap;
use Illuminate\Http\Request;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
       // Force HTTP in local environment
    // if ($this->app->environment('local')) {
    //     Log::info('forcing http scheme');
    //     URL::forceScheme('http');
    //     URL::forceRootUrl(config('app.url'));
    //     $this->app['request']->server->set('HTTPS', false);
    // }

        app()->terminating(function () {
            if (defined('LARAVEL_START')) {
                Log::info('Request Time: ' . (microtime(true) - LARAVEL_START) . ' seconds');
            }
        });
           // Add a custom URL generator for obfuscated routes
        //    URL::forceScheme('http');
           URL::macro('obfuscated', function ($routeName, $parameters = [], $absolute = true) {
            $uuid = RouteMap::getUuidForRoute($routeName);
        
            if (!$uuid) {
                Log::error("UUID not found for route: {$routeName}");
                throw new \Exception("UUID not found for route: {$routeName}");
            }
        
            
            return url($uuid, $parameters, $absolute);
        });

        Paginator::useTailwind();

        $this->configureRateLimiting();
    }

    protected function configureRateLimiting(): void
    {
        // Login forms: 5 tries a minute per account+IP, 30 a minute per IP.
        RateLimiter::for('login', function (Request $request) {
            $account = strtolower((string) ($request->input('school_id') ?? $request->input('Voucher') ?? $request->input('voucher')));

            return [
                Limit::perMinute(5)->by($account.'|'.$request->ip()),
                Limit::perMinute(30)->by($request->ip()),
            ];
        });

        // Ballot submission and other voter writes.
        RateLimiter::for('ballot', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));

        // Lookups against the university records API.
        RateLimiter::for('lookup', fn (Request $request) => Limit::perMinute(20)->by($request->user()?->id ?: $request->ip()));

        // Outgoing SMS across all queue workers.
        RateLimiter::for('sms', fn () => Limit::perMinute(max(1, (int) config('voting.sms_per_minute'))));
    }
}
