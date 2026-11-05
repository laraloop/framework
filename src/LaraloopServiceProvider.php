<?php

declare(strict_types=1);

namespace Laraloop;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Middleware\ThrottleRequestsWithRedis;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laraloop\Http\Auth\RedirectAuthenticated;
use Laraloop\Http\ResolvePanel;
use Laraloop\Http\Routing\PanelRoutes;
use Laraloop\Panels\PanelRegistry;

final class LaraloopServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/laraloop.php', 'laraloop');
        $this->app->singleton(PanelRegistry::class);
    }

    public function boot(PanelRegistry $panels): void
    {
        $kernel = $this->app->make(Kernel::class);
        foreach ([ResolvePanel::class, RedirectAuthenticated::class] as $middleware) {
            $kernel->addToMiddlewarePriorityBefore([
                ThrottleRequests::class,
                ThrottleRequestsWithRedis::class,
            ], $middleware);
        }
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'laraloop');
        $this->loadJsonTranslationsFrom(__DIR__.'/../resources/lang');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'laraloop');
        $this->publishes([__DIR__.'/../config/laraloop.php' => config_path('laraloop.php')], 'laraloop-config');
        $this->publishes([__DIR__.'/../database/migrations/2026_11_02_000000_create_laraloop_operations_table.php' => database_path('migrations/2026_11_02_000000_create_laraloop_operations_table.php')], 'laraloop-operations-migrations');
        foreach (['login', 'password.email', 'password.update'] as $operation) {
            RateLimiter::for('laraloop.auth.'.$operation, function (Request $request) use ($panels, $operation) {
                $panel = $panels->get((string) $request->route('_laraloop_panel'));
                $email = $request->input('email');
                $service = $operation === 'login' ? $panel->guard() : $panel->passwordBroker();

                return Limit::perMinute(5)
                    ->by(json_encode([$operation, $service, is_string($email) ? mb_strtolower(trim($email)) : '', $request->ip()], JSON_THROW_ON_ERROR))
                    ->response(fn (Request $request, array $headers) => redirect()->back()
                        ->withErrors(['auth' => __('laraloop::messages.auth_throttled', ['seconds' => $headers['Retry-After']])])
                        ->withInput($request->only('email'))
                        ->withHeaders($headers));
            });
        }
        $this->app->booted(function () use ($panels): void {
            if ($this->app->routesAreCached()) {
                return;
            }
            (new PanelRoutes)->register($panels);
        });
    }
}
