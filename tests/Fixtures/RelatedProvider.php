<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laraloop\Panels\PanelRegistry;

class RelatedProvider extends ServiceProvider
{
    public function boot(PanelRegistry $panels): void
    {
        LookupResource::$definition = null;
        RelatedResource::$standalone = RelatedResource::$rows = null;
        RelatedResource::$bulk = [];
        Gate::policy(LookupComment::class, LookupPolicy::class);
        $panels->register(RelatedPanel::make());
    }
}
