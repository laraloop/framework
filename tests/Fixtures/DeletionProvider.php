<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laraloop\Panels\PanelRegistry;

class DeletionProvider extends ServiceProvider
{
    public function boot(PanelRegistry $panels): void
    {
        DeletionResource::$definitions = null;
        Gate::policy(DeletionRecord::class, DeletionPolicy::class);
        $panels->register(DeletionPanel::make());
    }
}
