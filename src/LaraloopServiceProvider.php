<?php

declare(strict_types=1);

namespace Laraloop;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Laraloop\Http\ActionExecuteController;
use Laraloop\Http\ActionFormController;
use Laraloop\Http\HandleInertiaRequests;
use Laraloop\Http\ResolvePanel;
use Laraloop\Http\ResourceController;
use Laraloop\Http\ResourceFieldOptionsController;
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
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'laraloop');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'laraloop');
        $this->publishes([__DIR__.'/../config/laraloop.php' => config_path('laraloop.php')], 'laraloop-config');
        $this->app->booted(function () use ($panels): void {
            if ($this->app->routesAreCached()) {
                return;
            }
            foreach ($panels->all() as $panel) {
                foreach ($panels->resources($panel->key()) as $resource) {
                    $base = '/'.$panel->path().'/'.$resource->slug();
                    foreach ([['GET', '/_fields/{field}/options', ResourceFieldOptionsController::class, 'fields.options'], ['GET', '/_actions/{action}/form', ActionFormController::class, 'actions.form'], ['POST', '/_actions/{action}', ActionExecuteController::class, 'actions.execute']] as [$verb, $suffix, $controller, $operation]) {
                        Route::match([$verb], $base.$suffix, $controller)
                            ->middleware(['web', ResolvePanel::class, HandleInertiaRequests::class])
                            ->defaults('_laraloop_panel', $panel->key())
                            ->defaults('_laraloop_resource', $resource->key())
                            ->name($resource->routeName($panel->key(), $operation));
                    }
                    foreach ([['GET', '', 'index'], ['GET', '/create', 'create'], ['POST', '', 'store'], ['GET', '/{record}/edit', 'edit'], ['GET', '/{record}', 'show'], ['PATCH', '/{record}', 'update']] as [$verb,$suffix,$action]) {
                        Route::match([$verb], $base.$suffix, [ResourceController::class, $action])
                            ->middleware(['web', ResolvePanel::class, HandleInertiaRequests::class])
                            ->defaults('_laraloop_panel', $panel->key())
                            ->defaults('_laraloop_resource', $resource->key())
                            ->name($resource->routeName($panel->key(), $action));
                    }
                    foreach ([['GET', '/_actions/{action}/form', ActionFormController::class, 'actions.form'], ['POST', '/_actions/{action}', ActionExecuteController::class, 'actions.execute']] as [$verb, $suffix, $controller, $operation]) {
                        Route::match([$verb], $base.'/{record}/{relation}'.$suffix, $controller)
                            ->middleware(['web', ResolvePanel::class, HandleInertiaRequests::class])
                            ->defaults('_laraloop_panel', $panel->key())
                            ->defaults('_laraloop_resource', $resource->key())
                            ->name($resource->routeName($panel->key(), 'relation.'.$operation));
                    }
                    Route::get($base.'/{record}/{relation}/_fields/{field}/options', ResourceFieldOptionsController::class)
                        ->middleware(['web', ResolvePanel::class, HandleInertiaRequests::class])
                        ->defaults('_laraloop_panel', $panel->key())
                        ->defaults('_laraloop_resource', $resource->key())
                        ->name($resource->routeName($panel->key(), 'relation.fields.options'));
                    foreach ([['GET', '/create', 'create'], ['POST', '', 'store'], ['GET', '/{relatedRecord}/edit', 'edit'], ['GET', '/{relatedRecord}', 'show'], ['PATCH', '/{relatedRecord}', 'update']] as [$verb, $suffix, $action]) {
                        Route::match([$verb], $base.'/{record}/{relation}'.$suffix, [ResourceController::class, $action])
                            ->middleware(['web', ResolvePanel::class, HandleInertiaRequests::class])
                            ->defaults('_laraloop_panel', $panel->key())
                            ->defaults('_laraloop_resource', $resource->key())
                            ->name($resource->routeName($panel->key(), 'relation.'.$action));
                    }
                    Route::get($base.'/{record}/{relation}', ResourceRelationController::class)
                        ->middleware(['web', ResolvePanel::class, HandleInertiaRequests::class])
                        ->defaults('_laraloop_panel', $panel->key())
                        ->defaults('_laraloop_resource', $resource->key())
                        ->name($resource->routeName($panel->key(), 'relation'));
                }
            }
        });
    }
}
