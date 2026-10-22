<?php

declare(strict_types=1);

use App\Http\Controllers\BrowserEnvironmentController;
use App\Http\Controllers\HostController;
use App\Http\Controllers\SessionController;
use App\Http\Middleware\HandleHostInertiaRequests;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin/posts');
Route::get('/login', [SessionController::class, 'create'])->middleware('guest')->name('login');
Route::post('/login', [SessionController::class, 'store'])->middleware(['guest', 'throttle:5,1']);
Route::post('/logout', [SessionController::class, 'destroy'])->middleware('auth')->name('logout');
Route::get('/host', HostController::class)->middleware(HandleHostInertiaRequests::class);

if (app()->environment('browser-testing')) {
    Route::get('/_browser/environment', BrowserEnvironmentController::class)->withoutMiddleware('web');
}
