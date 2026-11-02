<?php

declare(strict_types=1);

namespace App\Providers;

use App\Laraloop\AccountPanel;
use App\Laraloop\AdminPanel;
use App\Laraloop\AuthenticationPanel;
use App\Laraloop\BrowserPanel;
use App\Laraloop\CustomAccountPanel;
use App\Laraloop\DashboardPanel;
use App\Laraloop\GlobalSearchPanel;
use App\Laraloop\ItalianAuthenticationPanel;
use App\Laraloop\ItalianDashboardPanel;
use App\Laraloop\LocalizationPanel;
use App\Laraloop\NotificationsPanel;
use App\Laraloop\OperationsPanel;
use App\Models\DetailPost;
use App\Models\User;
use App\Policies\PostPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laraloop\Panels\Panel;
use Laraloop\Panels\PanelRegistry;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(PanelRegistry $panels): void
    {
        Gate::policy(DetailPost::class, PostPolicy::class);
        Gate::define('accessLaraloopPanel', fn (User $user, Panel $panel) => $user->can_access_panel);
        Gate::define('viewDashboardSummary', fn (User $user) => $user->can_manage_posts);
        $panels->register(DashboardPanel::make());
        $panels->register(NotificationsPanel::make());
        $panels->register(OperationsPanel::make());
        $panels->register(GlobalSearchPanel::make());
        $panels->register(ItalianDashboardPanel::make());
        $panels->register(AdminPanel::make());
        $panels->register(AccountPanel::make());
        $panels->register(CustomAccountPanel::make());
        $panels->register(AuthenticationPanel::make());
        $panels->register(ItalianAuthenticationPanel::make());
        $panels->register(LocalizationPanel::make());
        if ($this->app->environment('browser-testing')) {
            $panels->register(BrowserPanel::make());
        }
    }
}
