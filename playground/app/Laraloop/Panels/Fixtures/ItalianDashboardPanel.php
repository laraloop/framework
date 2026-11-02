<?php

declare(strict_types=1);

namespace App\Laraloop\Panels\Fixtures;

use App\Laraloop\Panels\Demo\AdminPanel;
use App\Laraloop\Panels\Demo\DashboardPanel;
use App\Laraloop\PlaygroundPanels;

final class ItalianDashboardPanel extends DashboardPanel
{
    public function switchablePanels(): array
    {
        return [AdminPanel::class, ...PlaygroundPanels::fixtures()];
    }

    protected static string $key = 'app:panel:dashboard-it';

    protected static string $path = 'dashboard-it';

    protected function catalogWidgets(): array
    {
        return [];
    }

    public function locale(): string
    {
        return 'it';
    }
}
