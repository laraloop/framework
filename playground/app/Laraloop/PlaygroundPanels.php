<?php

declare(strict_types=1);

namespace App\Laraloop;

use App\Laraloop\Panels\Demo;
use App\Laraloop\Panels\Fixtures;
use Laraloop\Panels\Panel;

final class PlaygroundPanels
{
    /** @return list<class-string<Panel>> */
    public static function demos(): array
    {
        return [Demo\AdminPanel::class, Demo\DashboardPanel::class, Demo\GlobalSearchPanel::class,
            Demo\NotificationsPanel::class, Demo\OperationsPanel::class, Demo\AuthenticationPanel::class,
            Demo\AccountPanel::class, Demo\CustomAccountPanel::class];
    }

    /** @return list<class-string<Panel>> */
    public static function fixtures(): array
    {
        if (! app()->environment('testing', 'browser-testing')) {
            return [];
        }

        return [Fixtures\LocalizationPanel::class, Fixtures\ItalianAuthenticationPanel::class,
            Fixtures\ItalianDashboardPanel::class,
            ...(app()->environment('browser-testing') ? [Fixtures\BrowserPanel::class] : [])];
    }
}
