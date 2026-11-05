<?php

declare(strict_types=1);

namespace Laraloop\Http\Routing;

use Illuminate\Support\Facades\Route;
use Laraloop\Http\AccountController;
use Laraloop\Http\AuthorizePanel;
use Laraloop\Http\DashboardController;
use Laraloop\Http\GlobalSearchController;
use Laraloop\Http\HandleInertiaRequests;
use Laraloop\Http\NotificationsController;
use Laraloop\Http\OperationController;
use Laraloop\Http\ResolvePanel;
use Laraloop\Panels\PanelRegistry;

/** @internal */
final class PanelRoutes
{
    public function register(PanelRegistry $panels): void
    {
        foreach ($panels->all() as $panel) {
            Route::prefix($panel->path())->group(function () use ($panels, $panel): void {
                (new AuthRoutes)->register($panel);
                Route::middleware(['web', ResolvePanel::class, AuthorizePanel::class, HandleInertiaRequests::class])->group(function () use ($panels, $panel): void {
                    Route::get('_search', GlobalSearchController::class)
                        ->defaults('_laraloop_panel', $panel->key())
                        ->name("laraloop.{$panel->key()}.search.index");
                    if ($panel->dashboard() !== null) {
                        foreach ([['', 'show', 'show'], ['/widgets/{widget}', 'widget', 'widgets.show']] as [$suffix, $action, $operation]) {
                            Route::get('dashboard'.$suffix, [DashboardController::class, $action])
                                ->defaults('_laraloop_panel', $panel->key())
                                ->name("laraloop.{$panel->key()}.dashboard.{$operation}");
                        }
                    }
                    if ($panel->account() !== null) {
                        foreach ([['GET', '', 'index', 'index'], ['GET', '/{form}', 'show', 'show'], ['PATCH', '/{form}', 'update', 'update']] as [$verb, $suffix, $action, $operation]) {
                            Route::match([$verb], 'account'.$suffix, [AccountController::class, $action])
                                ->defaults('_laraloop_panel', $panel->key())
                                ->name("laraloop.{$panel->key()}.account.{$operation}");
                        }
                    }
                    if ($panel->hasDatabaseNotifications()) {
                        Route::get('notifications/operations/{operation}', OperationController::class)
                            ->defaults('_laraloop_panel', $panel->key())
                            ->name("laraloop.{$panel->key()}.notifications.operations.show");
                        foreach ([
                            ['GET', '', 'index', 'index'],
                            ['GET', '/unread-count', 'unreadCount', 'unread-count'],
                            ['POST', '/read-all', 'markAllRead', 'read-all'],
                            ['PATCH', '/{notification}', 'update', 'update'],
                            ['DELETE', '/{notification}', 'destroy', 'destroy'],
                        ] as [$verb, $suffix, $action, $operation]) {
                            Route::match([$verb], 'notifications'.$suffix, [NotificationsController::class, $action])
                                ->defaults('_laraloop_panel', $panel->key())
                                ->name("laraloop.{$panel->key()}.notifications.{$operation}");
                        }
                    }
                    foreach ($panels->resources($panel->key()) as $resource) {
                        (new ResourceRoutes)->register($panel, $resource);
                    }
                });
            });
        }
    }
}
