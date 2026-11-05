<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Support\ServiceProvider;
use Laraloop\Accounts\Account;
use Laraloop\Dashboards\Dashboard;
use Laraloop\Panels\PanelRegistry;

class PanelRoutesProvider extends ServiceProvider
{
    public static int $boots = 0;

    public function boot(PanelRegistry $panels): void
    {
        self::$boots++;
        $panels->register(RoutesPanel::make());
        $panels->register(RoutesBarePanel::make());
    }
}

class RoutesPanel extends AuthenticationPanel
{
    protected static string $key = 'routes';

    protected static string $path = 'routes';

    protected static bool $databaseNotifications = true;

    public function dashboard(): ?Dashboard
    {
        return Dashboard::make();
    }

    public function account(): ?Account
    {
        return Account::make();
    }

    public function resources(): array
    {
        return [PostResource::make()->query(function () {
            throw new \LogicException('No application query belongs in route registration.');
        })];
    }
}

class RoutesBarePanel extends TestPanel
{
    protected static string $key = 'bare';

    protected static string $path = 'bare';

    public function resources(): array
    {
        return [];
    }
}
