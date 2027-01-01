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
    public function boot(PanelRegistry $panels): void
    {
        $panels->register(AdminPanel::make());
        Gate::define('accessLaraloopPanel', fn (User $user, Panel $panel): bool => in_array($user->email, ['admin@example.com', 'reader@example.com'], true));
    }
}
