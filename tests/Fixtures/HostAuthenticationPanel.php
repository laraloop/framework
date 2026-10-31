<?php

namespace Laraloop\Tests\Fixtures;

class HostAuthenticationPanel extends TestPanel
{
    protected static string $key = 'tests:host';

    protected static string $path = 'host';

    protected static bool $passwordReset = true;

    protected static ?string $passwordBroker = 'members';

    public function loginUrl(): ?string
    {
        return config('test.host_login');
    }

    public function logoutUrl(): ?string
    {
        return config('test.host_logout');
    }
}
