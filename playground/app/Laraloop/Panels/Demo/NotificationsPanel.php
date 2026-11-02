<?php

declare(strict_types=1);

namespace App\Laraloop\Panels\Demo;

class NotificationsPanel extends DashboardPanel
{
    protected static string $key = 'app:panel:notifications';

    protected static string $path = 'notifications-demo';

    protected static bool $databaseNotifications = true;

    public function label(): string
    {
        return 'Notifications demo';
    }
}
