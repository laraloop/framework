<?php

declare(strict_types=1);

namespace Laraloop\Http\Routing;

use Illuminate\Support\Facades\Route;
use Laraloop\Http\ActionCandidatesController;
use Laraloop\Http\ActionExecuteController;
use Laraloop\Http\ActionFormController;
use Laraloop\Http\ResourceController;
use Laraloop\Http\ResourceFieldOptionsController;
use Laraloop\Http\ResourceFileController;
use Laraloop\Http\ResourceRelationController;
use Laraloop\Panels\Panel;
use Laraloop\Resources\ResourceConfiguration;

/** @internal */
final class ResourceRoutes
{
    public function register(Panel $panel, ResourceConfiguration $resource): void
    {
        Route::prefix($resource->slug())->name($resource->routeName($panel->key(), ''))->group(function () use ($panel, $resource): void {
            foreach ([
                ['GET', '/_files/{record}/{surface}/{component}/{purpose}', ResourceFileController::class, 'files'],
                ['GET', '/_fields/{field}/options', ResourceFieldOptionsController::class, 'fields.options'],
                ['GET', '/_actions/{action}/form', ActionFormController::class, 'actions.form'],
                ['POST', '/_actions/{action}', ActionExecuteController::class, 'actions.execute'],
            ] as [$verb, $suffix, $controller, $operation]) {
                Route::match([$verb], $suffix, $controller)
                    ->defaults('_laraloop_panel', $panel->key())
                    ->defaults('_laraloop_resource', $resource->key())
                    ->name($operation);
            }
            foreach ([
                ['GET', '', 'index'],
                ['GET', '/create', 'create'],
                ['POST', '', 'store'],
                ['GET', '/{record}/edit', 'edit'],
                ['GET', '/{record}', 'show'],
                ['PATCH', '/{record}', 'update'],
            ] as [$verb,$suffix,$action]) {
                Route::match([$verb], $suffix, [ResourceController::class, $action])
                    ->defaults('_laraloop_panel', $panel->key())
                    ->defaults('_laraloop_resource', $resource->key())
                    ->name($action);
            }
            foreach ([
                ['GET', '/_actions/{action}/candidates', ActionCandidatesController::class, 'actions.candidates'],
                ['GET', '/_actions/{action}/_files/{relatedRecord}/{component}/{purpose}', ResourceFileController::class, 'actions.files'],
                ['GET', '/_files/{relatedRecord}/{surface}/{component}/{purpose}', ResourceFileController::class, 'files'],
                ['GET', '/_actions/{action}/form', ActionFormController::class, 'actions.form'],
                ['POST', '/_actions/{action}', ActionExecuteController::class, 'actions.execute'],
            ] as [$verb, $suffix, $controller, $operation]) {
                Route::match([$verb], '/{record}/{relation}'.$suffix, $controller)
                    ->defaults('_laraloop_panel', $panel->key())
                    ->defaults('_laraloop_resource', $resource->key())
                    ->name('relation.'.$operation);
            }
            Route::get('/{record}/{relation}/_fields/{field}/options', ResourceFieldOptionsController::class)
                ->defaults('_laraloop_panel', $panel->key())
                ->defaults('_laraloop_resource', $resource->key())
                ->name('relation.fields.options');
            foreach ([
                ['GET', '/create', 'create'],
                ['POST', '', 'store'],
                ['GET', '/{relatedRecord}/edit', 'edit'],
                ['GET', '/{relatedRecord}', 'show'],
                ['PATCH', '/{relatedRecord}', 'update'],
            ] as [$verb, $suffix, $action]) {
                Route::match([$verb], '/{record}/{relation}'.$suffix, [ResourceController::class, $action])
                    ->defaults('_laraloop_panel', $panel->key())
                    ->defaults('_laraloop_resource', $resource->key())
                    ->name('relation.'.$action);
            }
            Route::get('/{record}/{relation}', ResourceRelationController::class)
                ->defaults('_laraloop_panel', $panel->key())
                ->defaults('_laraloop_resource', $resource->key())
                ->name('relation');
        });
    }
}
