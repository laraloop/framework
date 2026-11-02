<?php

namespace Laraloop\Tests\Fixtures;

class QueuedRelatedPanel extends RelatedPanel
{
    protected static string $key = 'tests:queued-related';

    protected static string $path = 'queued-related';

    protected static string $guard = 'panel';

    protected static bool $databaseNotifications = true;
}
