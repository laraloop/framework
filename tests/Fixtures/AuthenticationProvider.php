<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Support\ServiceProvider;
use Laraloop\Panels\PanelRegistry;

class AuthenticationProvider extends ServiceProvider
{
    public function boot(PanelRegistry $panels): void
    {
        $panels->register(HostAuthenticationPanel::make());
        $panels->register(AuthenticationPanel::make());
        $panels->register(ItalianAuthenticationPanel::make());
    }
}
