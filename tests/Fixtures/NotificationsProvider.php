<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Support\ServiceProvider;
use Laraloop\Panels\PanelRegistry;

class NotificationsProvider extends ServiceProvider
{
    public function boot(PanelRegistry $panels): void
    {
        $panels->register(NotificationsPanel::make());
        $panels->register(OtherNotificationsPanel::make());
    }
}
