<?php

declare(strict_types=1);

namespace App\Providers;

use App\Laraloop\AccountPanel;
use App\Laraloop\AdminPanel;
use App\Laraloop\AuthenticationPanel;
use App\Laraloop\BrowserPanel;
use App\Laraloop\CustomAccountPanel;
use App\Laraloop\ItalianAuthenticationPanel;
use App\Laraloop\LocalizationPanel;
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
