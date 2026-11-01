<?php

declare(strict_types=1);

namespace App\Laraloop\Widgets;

use App\Models\Post;
use Laraloop\Widgets\Partition;
use Laraloop\Widgets\WidgetContext;

class PostsByStatus extends Partition
{
    protected function setUp(): void
    {
        $this->count(fn (WidgetContext $context) => Post::query()->where('user_id', $context->request->user()?->getAuthIdentifier()))
            ->groupBy('status')->labels(['draft' => __('dashboard.draft'), 'published' => __('dashboard.published_label')])
            ->colors(['draft' => 'orange', 'published' => 'blue'])->legendValues('both')->periods([1, 14, 30, 90], default: 30);
    }
}
