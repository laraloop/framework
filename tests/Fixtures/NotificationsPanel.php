<?php

namespace Laraloop\Tests\Fixtures;

class NotificationsPanel extends AuthenticationPanel
{
    protected static string $key = 'tests:notifications';

    protected static string $path = 'inbox';

    protected static bool $databaseNotifications = true;
}
