<?php

declare(strict_types=1);

namespace App\Laraloop;

/** Second real Panel registered only by the isolated browser fixture. */
class BrowserPanel extends AdminPanel
{
    protected static string $key = 'app:panel:browser';

    protected static string $path = '_browser/panel';

    public function label(): string
    {
        return 'Browser fixture Panel';
    }
}
