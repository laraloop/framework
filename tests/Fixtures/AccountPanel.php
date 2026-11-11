<?php

namespace Laraloop\Tests\Fixtures;

use Laraloop\Accounts\Account;

class AccountPanel extends AuthenticationPanel
{
    protected static string $key = 'tests:account';

    protected static string $path = 'personal';

    public static ?Account $definition;

    public array $themes = [];

    public string $defaultTheme = 'laraloop:petrol';

    public function theme(): string
    {
        return $this->defaultTheme;
    }

    public function availableThemes(): array
    {
        return $this->themes;
    }

    public function account(): ?Account
    {
        return static::$definition;
    }

    public function resources(): array
    {
        return [];
    }
}
