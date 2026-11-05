<?php

declare(strict_types=1);

namespace Laraloop;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Middleware\ThrottleRequestsWithRedis;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Laraloop\Http\AccountController;
use Laraloop\Http\ActionCandidatesController;
use Laraloop\Http\ActionExecuteController;
use Laraloop\Http\ActionFormController;
use Laraloop\Http\Auth\ForgotPasswordController;
use Laraloop\Http\Auth\RedirectAuthenticated;
use Laraloop\Http\Auth\ResetPasswordController;
use Laraloop\Http\Auth\SessionController;
use Laraloop\Http\AuthorizePanel;
use Laraloop\Http\DashboardController;
use Laraloop\Http\GlobalSearchController;
use Laraloop\Http\HandleInertiaRequests;
use Laraloop\Http\NotificationsController;
use Laraloop\Http\OperationController;
use Laraloop\Http\ResolvePanel;
use Laraloop\Http\ResourceController;
use Laraloop\Http\ResourceFieldOptionsController;
use Laraloop\Http\ResourceFileController;
use Laraloop\Http\ResourceRelationController;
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
            foreach ($panels->all() as $panel) {
                if ($panel->hasLogin()) {
                    foreach ([['GET', 'login', 'create', 'login'], ['POST', 'login', 'store', 'login.store'], ['POST', 'logout', 'destroy', 'logout']] as [$verb, $path, $action, $operation]) {
                        $middleware = ['web', ResolvePanel::class, HandleInertiaRequests::class];
                        if ($operation !== 'logout') {
                            $middleware[] = RedirectAuthenticated::class;
                        }
                        if ($operation === 'login.store') {
                            $middleware[] = 'throttle:laraloop.auth.login';
                        }
                        Route::match([$verb], '/'.$panel->path().'/'.$path, [SessionController::class, $action])
                            ->middleware($middleware)
                            ->defaults('_laraloop_panel', $panel->key())
                            ->defaults('_laraloop_auth', true)
                            ->name("laraloop.{$panel->key()}.auth.{$operation}");
                    }
                }
                if ($panel->hasPasswordReset()) {
                    foreach ([
                        ['GET', 'forgot-password', ForgotPasswordController::class, 'create', 'password.request'],
                        ['POST', 'forgot-password', ForgotPasswordController::class, 'store', 'password.email'],
                        ['GET', 'reset-password/{token}', ResetPasswordController::class, 'create', 'password.reset'],
                        ['POST', 'reset-password', ResetPasswordController::class, 'store', 'password.update'],
                    ] as [$verb, $path, $controller, $action, $operation]) {
                        $middleware = ['web', ResolvePanel::class, HandleInertiaRequests::class, RedirectAuthenticated::class];
                        if ($verb === 'POST') {
                            $middleware[] = 'throttle:laraloop.auth.'.$operation;
                        }
                        Route::match([$verb], '/'.$panel->path().'/'.$path, [$controller, $action])
                            ->middleware($middleware)
                            ->defaults('_laraloop_panel', $panel->key())
                            ->defaults('_laraloop_auth', true)
                            ->name("laraloop.{$panel->key()}.auth.{$operation}");
                    }
                }
                Route::get('/'.$panel->path().'/_search', GlobalSearchController::class)
                    ->middleware(['web', ResolvePanel::class, AuthorizePanel::class, HandleInertiaRequests::class])
                    ->defaults('_laraloop_panel', $panel->key())
                    ->name("laraloop.{$panel->key()}.search.index");
                if ($panel->dashboard() !== null) {
                    foreach ([['', 'show', 'show'], ['/widgets/{widget}', 'widget', 'widgets.show']] as [$suffix, $action, $operation]) {
                        Route::get('/'.$panel->path().'/dashboard'.$suffix, [DashboardController::class, $action])
                            ->middleware(['web', ResolvePanel::class, AuthorizePanel::class, HandleInertiaRequests::class])
                            ->defaults('_laraloop_panel', $panel->key())
                            ->name("laraloop.{$panel->key()}.dashboard.{$operation}");
                    }
                }
                if ($panel->account() !== null) {
                    foreach ([['GET', '', 'index', 'index'], ['GET', '/{form}', 'show', 'show'], ['PATCH', '/{form}', 'update', 'update']] as [$verb, $suffix, $action, $operation]) {
                        Route::match([$verb], '/'.$panel->path().'/account'.$suffix, [AccountController::class, $action])
                            ->middleware(['web', ResolvePanel::class, AuthorizePanel::class, HandleInertiaRequests::class])
                            ->defaults('_laraloop_panel', $panel->key())
                            ->name("laraloop.{$panel->key()}.account.{$operation}");
                    }
                }
                if ($panel->hasDatabaseNotifications()) {
                    Route::get('/'.$panel->path().'/notifications/operations/{operation}', OperationController::class)
                        ->middleware(['web', ResolvePanel::class, AuthorizePanel::class, HandleInertiaRequests::class])
                        ->defaults('_laraloop_panel', $panel->key())
                        ->name("laraloop.{$panel->key()}.notifications.operations.show");
                    foreach ([['GET', '', 'index', 'index'], ['GET', '/unread-count', 'unreadCount', 'unread-count'], ['POST', '/read-all', 'markAllRead', 'read-all'], ['PATCH', '/{notification}', 'update', 'update'], ['DELETE', '/{notification}', 'destroy', 'destroy']] as [$verb, $suffix, $action, $operation]) {
                        Route::match([$verb], '/'.$panel->path().'/notifications'.$suffix, [NotificationsController::class, $action])
                            ->middleware(['web', ResolvePanel::class, AuthorizePanel::class, HandleInertiaRequests::class])
                            ->defaults('_laraloop_panel', $panel->key())
                            ->name("laraloop.{$panel->key()}.notifications.{$operation}");
                    }
                }
                foreach ($panels->resources($panel->key()) as $resource) {
                    $base = '/'.$panel->path().'/'.$resource->slug();
                    foreach ([['GET', '/_files/{record}/{surface}/{component}/{purpose}', ResourceFileController::class, 'files'], ['GET', '/_fields/{field}/options', ResourceFieldOptionsController::class, 'fields.options'], ['GET', '/_actions/{action}/form', ActionFormController::class, 'actions.form'], ['POST', '/_actions/{action}', ActionExecuteController::class, 'actions.execute']] as [$verb, $suffix, $controller, $operation]) {
                        Route::match([$verb], $base.$suffix, $controller)
                            ->middleware(['web', ResolvePanel::class, AuthorizePanel::class, HandleInertiaRequests::class])
                            ->defaults('_laraloop_panel', $panel->key())
                            ->defaults('_laraloop_resource', $resource->key())
                            ->name($resource->routeName($panel->key(), $operation));
                    }
                    foreach ([['GET', '', 'index'], ['GET', '/create', 'create'], ['POST', '', 'store'], ['GET', '/{record}/edit', 'edit'], ['GET', '/{record}', 'show'], ['PATCH', '/{record}', 'update']] as [$verb,$suffix,$action]) {
                        Route::match([$verb], $base.$suffix, [ResourceController::class, $action])
                            ->middleware(['web', ResolvePanel::class, AuthorizePanel::class, HandleInertiaRequests::class])
                            ->defaults('_laraloop_panel', $panel->key())
                            ->defaults('_laraloop_resource', $resource->key())
                            ->name($resource->routeName($panel->key(), $action));
                    }
                    foreach ([['GET', '/_actions/{action}/candidates', ActionCandidatesController::class, 'actions.candidates'], ['GET', '/_actions/{action}/_files/{relatedRecord}/{component}/{purpose}', ResourceFileController::class, 'actions.files'], ['GET', '/_files/{relatedRecord}/{surface}/{component}/{purpose}', ResourceFileController::class, 'files'], ['GET', '/_actions/{action}/form', ActionFormController::class, 'actions.form'], ['POST', '/_actions/{action}', ActionExecuteController::class, 'actions.execute']] as [$verb, $suffix, $controller, $operation]) {
                        Route::match([$verb], $base.'/{record}/{relation}'.$suffix, $controller)
                            ->middleware(['web', ResolvePanel::class, AuthorizePanel::class, HandleInertiaRequests::class])
                            ->defaults('_laraloop_panel', $panel->key())
                            ->defaults('_laraloop_resource', $resource->key())
                            ->name($resource->routeName($panel->key(), 'relation.'.$operation));
                    }
                    Route::get($base.'/{record}/{relation}/_fields/{field}/options', ResourceFieldOptionsController::class)
                        ->middleware(['web', ResolvePanel::class, AuthorizePanel::class, HandleInertiaRequests::class])
                        ->defaults('_laraloop_panel', $panel->key())
                        ->defaults('_laraloop_resource', $resource->key())
                        ->name($resource->routeName($panel->key(), 'relation.fields.options'));
                    foreach ([['GET', '/create', 'create'], ['POST', '', 'store'], ['GET', '/{relatedRecord}/edit', 'edit'], ['GET', '/{relatedRecord}', 'show'], ['PATCH', '/{relatedRecord}', 'update']] as [$verb, $suffix, $action]) {
                        Route::match([$verb], $base.'/{record}/{relation}'.$suffix, [ResourceController::class, $action])
                            ->middleware(['web', ResolvePanel::class, AuthorizePanel::class, HandleInertiaRequests::class])
                            ->defaults('_laraloop_panel', $panel->key())
                            ->defaults('_laraloop_resource', $resource->key())
                            ->name($resource->routeName($panel->key(), 'relation.'.$action));
                    }
                    Route::get($base.'/{record}/{relation}', ResourceRelationController::class)
                        ->middleware(['web', ResolvePanel::class, AuthorizePanel::class, HandleInertiaRequests::class])
                        ->defaults('_laraloop_panel', $panel->key())
                        ->defaults('_laraloop_resource', $resource->key())
                        ->name($resource->routeName($panel->key(), 'relation'));
                }
            }
        });
    }
}
