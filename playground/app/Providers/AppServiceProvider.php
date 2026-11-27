<?php

declare(strict_types=1);

namespace App\Providers;

use App\Laraloop\PlaygroundPanels;
use App\Models\DetailPost;
use App\Models\User;
use App\Policies\PostPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Laraloop\Panels\Panel;
use Laraloop\Panels\PanelRegistry;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(PanelRegistry $panels): void
    {
        if (app()->environment('browser-testing')) {
            Vite::useBuildDirectory(config()->string('browser.build_directory'));
        }

        Gate::policy(DetailPost::class, PostPolicy::class);
        Gate::define('accessLaraloopPanel', fn (User $user, Panel $panel) => $user->can_access_panel);
        Gate::define('viewDashboardSummary', fn (User $user) => $user->can_manage_posts);
        foreach ([...PlaygroundPanels::demos(), ...PlaygroundPanels::fixtures()] as $panel) {
            $panels->register($panel::make());
        }
    }
}
