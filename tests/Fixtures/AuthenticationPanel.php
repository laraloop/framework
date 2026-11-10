<?php

namespace Laraloop\Tests\Fixtures;

class AuthenticationPanel extends TestPanel
{
    protected static string $key = 'tests:auth';

    protected static string $path = 'auth';

    protected static string $guard = 'panel';

    protected static bool $login = true;

    protected static bool $passwordReset = true;

    protected static ?string $passwordBroker = 'members';

    public function theme(): string
    {
        return 'laraloop:petrol';
    }

    public function homeUrl(): string
    {
        return url('/auth/posts');
    }
}
