<?php

declare(strict_types=1);

namespace App\Laraloop\Panels\Demo;

use App\Laraloop\Accounts\AppAccount;
use Laraloop\Accounts\Account;

class CustomAccountPanel extends AccountPanel
{
    protected static string $key = 'app:panel:custom-account';

    protected static string $path = 'account-custom';

    public function theme(): string
    {
        return 'app:ocean';
    }

    public function availableThemes(): array
    {
        return ['laraloop:sage' => 'Sage', 'app:ocean' => 'Ocean'];
    }

    public function label(): string
    {
        return __('demo.custom_account_panel');
    }

    public function account(): ?Account
    {
        return AppAccount::make();
    }
}
