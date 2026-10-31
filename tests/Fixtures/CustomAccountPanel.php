<?php

namespace Laraloop\Tests\Fixtures;

use Laraloop\Accounts\Account;

class CustomAccountPanel extends AccountPanel
{
    protected static string $key = 'tests:custom-account';

    protected static string $path = 'personal-custom';

    protected static string $guard = 'web';

    public static ?Account $definition;

    public function resources(): array
    {
        return [PostResource::make()];
    }
}
