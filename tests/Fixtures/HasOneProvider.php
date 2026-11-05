<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laraloop\Panels\PanelRegistry;

class HasOneProvider extends ServiceProvider
{
    public function boot(PanelRegistry $panels): void
    {
        LookupResource::$definition = null;
        RelatedResource::$detail = RelatedResource::$beforeSaving = RelatedResource::$afterSaving = RelatedResource::$editFactory = null;
        RelatedResource::$edit = [];
        Gate::policy(LookupComment::class, LookupPolicy::class);
        $panels->register(HasOnePanel::make());
    }
}
