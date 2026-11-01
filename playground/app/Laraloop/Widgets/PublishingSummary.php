<?php

declare(strict_types=1);

namespace App\Laraloop\Widgets;

use App\Models\Post;
use Laraloop\Support\NumberValue;
use Laraloop\Widgets\Widget;
use Laraloop\Widgets\WidgetContext;

final class PublishingSummary extends Widget
{
    protected function setUp(): void
    {
        $this->label(__('dashboard.summary'))->description(__('dashboard.summary_description'));
    }

    public function type(): string
    {
        return 'app:publishing-summary';
    }

    protected function resolveData(WidgetContext $context): array
    {
        $rows = Post::query()->where('user_id', $context->request->user()?->getAuthIdentifier())->select('status')->selectRaw('COUNT(*) AS total')->groupBy('status')->get();

        return ['items' => $rows->map(fn ($row) => ['label' => __('demo.'.$row->status), 'text' => NumberValue::text($row->getAttribute('total'))])->all()];
    }
}
