<?php

declare(strict_types=1);

namespace Laraloop\Http\Routing;

use Illuminate\Support\Facades\Route;
use Laraloop\Http\Auth\ForgotPasswordController;
use Laraloop\Http\Auth\RedirectAuthenticated;
use Laraloop\Http\Auth\ResetPasswordController;
use Laraloop\Http\Auth\SessionController;
use Laraloop\Http\HandleInertiaRequests;
use Laraloop\Http\ResolvePanel;
use Laraloop\Panels\Panel;

/** @internal */
final class AuthRoutes
{
    public function register(Panel $panel): void
    {
        Route::name("laraloop.{$panel->key()}.auth.")->middleware(['web', ResolvePanel::class, HandleInertiaRequests::class])->group(function () use ($panel): void {
            if ($panel->hasLogin()) {
                foreach ([['GET', 'login', 'create', 'login'], ['POST', 'login', 'store', 'login.store'], ['POST', 'logout', 'destroy', 'logout']] as [$verb, $path, $action, $operation]) {
                    $middleware = [];
                    if ($operation !== 'logout') {
                        $middleware[] = RedirectAuthenticated::class;
                    }
                    if ($operation === 'login.store') {
                        $middleware[] = 'throttle:laraloop.auth.login';
                    }
                    Route::match([$verb], $path, [SessionController::class, $action])
                        ->middleware($middleware)
                        ->defaults('_laraloop_panel', $panel->key())
                        ->defaults('_laraloop_auth', true)
                        ->name($operation);
                }
            }
            if ($panel->hasPasswordReset()) {
                foreach ([
                    ['GET', 'forgot-password', ForgotPasswordController::class, 'create', 'password.request'],
                    ['POST', 'forgot-password', ForgotPasswordController::class, 'store', 'password.email'],
                    ['GET', 'reset-password/{token}', ResetPasswordController::class, 'create', 'password.reset'],
                    ['POST', 'reset-password', ResetPasswordController::class, 'store', 'password.update'],
                ] as [$verb, $path, $controller, $action, $operation]) {
                    $middleware = [RedirectAuthenticated::class];
                    if ($verb === 'POST') {
                        $middleware[] = 'throttle:laraloop.auth.'.$operation;
                    }
                    Route::match([$verb], $path, [$controller, $action])
                        ->middleware($middleware)
                        ->defaults('_laraloop_panel', $panel->key())
                        ->defaults('_laraloop_auth', true)
                        ->name($operation);
                }
            }
        });
    }
}
