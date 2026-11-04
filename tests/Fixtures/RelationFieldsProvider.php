<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laraloop\Panels\PanelRegistry;

class RelationFieldsProvider extends ServiceProvider
{
    public static ?string $connection = null;

    public static ?\Closure $targetQuery = null;

    public static ?\Closure $title = null;

    public function boot(PanelRegistry $panels): void
    {
        self::$connection = null;
        RelationFieldResource::$related = [];
        self::$targetQuery = self::$title = null;
        RelationFieldResource::$definition = RelationFieldResource::$before = RelationFieldResource::$after = null;
        Gate::policy(RelationFieldPost::class, PostPolicy::class);
        Gate::policy(RelationTag::class, RelationTagPolicy::class);
        $panels->register(RelationFieldsPanel::make());
    }
}
