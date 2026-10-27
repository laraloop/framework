<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laraloop\Panels\PanelRegistry;

class LookupProvider extends ServiceProvider
{
    public function boot(PanelRegistry $panels): void
    {
        LookupResource::$definition = null;
        Gate::policy(LookupComment::class, LookupPolicy::class);
        $panels->register(LookupPanel::make());
    }
}
