<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laraloop\Panels\PanelRegistry;

class UploadProvider extends ServiceProvider
{
    public function boot(PanelRegistry $panels): void
    {
        UploadResource::$definition = null;
        UploadResource::$tableDefinition = null;
        UploadResource::$detailDefinition = null;
        UploadResource::$before = UploadResource::$after = null;
        Gate::policy(UploadRecord::class, UploadPolicy::class);
        Gate::policy(UploadParent::class, UploadPolicy::class);
        $panels->register(UploadPanel::make());
    }
}
