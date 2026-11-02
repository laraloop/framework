<?php

declare(strict_types=1);

namespace App\Laraloop\Panels\Demo;

use Laraloop\Accounts\Account;

class AccountPanel extends AuthenticationPanel
{
    protected static string $key = 'app:panel:account';

    protected static string $path = 'account-demo';

    protected static bool $login = false;

    protected static bool $passwordReset = false;

    public function label(): string
    {
        return __('demo.account_panel');
    }

    public function homeUrl(): string
    {
        return url('/'.$this->path().'/account');
    }

    public function account(): ?Account
    {
        return Account::make();
    }

    public function logoutUrl(): ?string
    {
        return route('logout');
    }
}
