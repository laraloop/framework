<?php

namespace Laraloop\Tests\Fixtures;

use Laraloop\Accounts\Account;

class AccountPanel extends AuthenticationPanel
{
    protected static string $key = 'tests:account';

    protected static string $path = 'personal';

    public static ?Account $definition;

    public function account(): ?Account
    {
        return static::$definition;
    }

    public function resources(): array
    {
        return [];
    }
}
