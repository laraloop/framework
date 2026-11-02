<?php

declare(strict_types=1);

namespace App\Laraloop\Panels\Fixtures;

use App\Laraloop\Panels\Demo\AdminPanel;
use App\Laraloop\Panels\Demo\AuthenticationPanel;
use App\Laraloop\PlaygroundPanels;

class ItalianAuthenticationPanel extends AuthenticationPanel
{
    public function switchablePanels(): array
    {
        return [AdminPanel::class, ...PlaygroundPanels::fixtures()];
    }

    protected static string $key = 'app:panel:auth-it';

    protected static string $path = 'auth-it';

    public function locale(): string
    {
        return 'it';
    }
}
