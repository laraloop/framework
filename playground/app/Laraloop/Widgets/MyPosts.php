<?php

declare(strict_types=1);

namespace App\Laraloop\Widgets;

use App\Models\Post;
use Laraloop\Widgets\Counter;
use Laraloop\Widgets\WidgetContext;

final class MyPosts extends Counter
{
    protected function setUp(): void
    {
        $this->label(__('dashboard.my_posts'))->description(__('dashboard.my_posts_description'))
            ->count(fn (WidgetContext $context) => Post::query()->where('user_id', $context->request->user()?->getAuthIdentifier()))
            ->periods([14, 30, 90], default: 30)->compare(higherIsBetter: true);
    }
}
