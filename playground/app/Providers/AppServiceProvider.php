<?php

declare(strict_types=1);

namespace App\Providers;

use App\Laraloop\AdminPanel;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laraloop\Panels\Panel;
use Laraloop\Panels\PanelRegistry;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(PanelRegistry $panels): void
    {
        Gate::define('accessLaraloopPanel', fn (User $user, Panel $panel) => $user->can_access_panel);
        $panels->register(AdminPanel::make());
    }
}
