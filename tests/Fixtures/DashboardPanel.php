<?php

namespace Laraloop\Tests\Fixtures;

use Laraloop\Accounts\Account;
use Laraloop\Dashboards\Dashboard;

class DashboardPanel extends AuthenticationPanel
{
    protected static string $key = 'tests:dashboard';

    protected static string $path = 'metrics';

    public static ?Dashboard $definition = null;

    public function dashboard(): ?Dashboard
    {
        return static::$definition;
    }

    public function resources(): array
    {
        return [];
    }

    public function account(): ?Account
    {
        return Account::make();
    }
}
