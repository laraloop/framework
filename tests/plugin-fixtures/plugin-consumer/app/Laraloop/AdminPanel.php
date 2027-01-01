<?php

declare(strict_types=1);

namespace App\Laraloop;

use Laraloop\Panels\Panel;

class AdminPanel extends Panel
{
    protected static string $key = 'fixture:admin';

    protected static string $path = 'admin';

    protected static bool $login = true;

    public function label(): string
    {
        return 'Paragraph plugin';
    }

    public function homeUrl(): string
    {
        return url('/admin/posts');
    }

    public function locale(): string
    {
        return 'en';
    }

    public function resources(): array
    {
        return [PostResource::make()];
    }
}
