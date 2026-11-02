<?php

declare(strict_types=1);

namespace App\Laraloop\Panels\Fixtures;

use App\Laraloop\Panels\Demo\AdminPanel;
use App\Laraloop\PlaygroundPanels;

/** Second real Panel registered only by the isolated browser fixture. */
class BrowserPanel extends AdminPanel
{
    public function switchablePanels(): array
    {
        return [AdminPanel::class, ...PlaygroundPanels::fixtures()];
    }

    protected static string $key = 'app:panel:browser';

    protected static string $path = '_browser/panel';

    public function label(): string
    {
        return 'Browser fixture Panel';
    }
}
