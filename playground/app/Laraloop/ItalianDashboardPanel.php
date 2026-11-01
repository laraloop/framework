<?php

declare(strict_types=1);

namespace App\Laraloop;

final class ItalianDashboardPanel extends DashboardPanel
{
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
