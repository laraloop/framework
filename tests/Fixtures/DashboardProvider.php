<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Support\ServiceProvider;
use Laraloop\Panels\PanelRegistry;

class DashboardProvider extends ServiceProvider
{
    public function boot(PanelRegistry $panels): void
    {
        $panels->register(DashboardPanel::make());
    }
}
