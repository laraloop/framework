<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Support\ServiceProvider;
use Laraloop\Panels\PanelRegistry;

class AccountProvider extends ServiceProvider
{
    public function boot(PanelRegistry $panels): void
    {
        $panels->register(AccountPanel::make());
        $panels->register(CustomAccountPanel::make());
    }
}
