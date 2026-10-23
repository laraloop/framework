<?php

declare(strict_types=1);

namespace App\Laraloop;

use App\Laraloop\Fields\ParagraphTitle;
use App\Laraloop\Filters\SegmentedSelectFilter;
use Laraloop\Forms\Fields\Text;
use Laraloop\Tables\Filters\SelectFilter;

class ExtendedPostResource extends PostResource
{
    protected static string $key = 'app:resource:extended-posts';

    protected static string $slug = 'extended-posts';

    public function label(): string
    {
        return __('Extended posts');
    }

    protected function statusFilter(): SelectFilter
    {
        return SegmentedSelectFilter::make('status')->label(__('Status'))->options(['draft' => __('Draft'), 'published' => __('Published')])->operators(['is', 'is_not']);
    }

    protected function titleField(): Text
    {
        return ParagraphTitle::make('title')->label(__('Title'))->rules(['required', 'max:200']);
    }
}
