<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laraloop\Panels\PanelRegistry;

class TestProvider extends ServiceProvider
{
    public function boot(PanelRegistry $panels): void
    {
        Gate::define('accessLaraloopPanel', fn (User $user) => $user->panel !== false);
        Gate::policy(Post::class, PostPolicy::class);
        Gate::policy(RoutePost::class, PostPolicy::class);
        $panels->register(TestPanel::make());
        $panels->register(OtherPanel::make());
    }
}
