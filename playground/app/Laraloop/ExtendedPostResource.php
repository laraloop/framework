<?php

declare(strict_types=1);

namespace App\Laraloop;

use App\Laraloop\Fields\ParagraphTitle;
use Laraloop\Forms\Fields\Text;

class ExtendedPostResource extends PostResource
{
    protected static string $key = 'app:resource:extended-posts';

    protected static string $slug = 'extended-posts';

    public function label(): string
    {
        return __('Extended posts');
    }

    protected function titleField(): Text
    {
        return ParagraphTitle::make('title')->label(__('Title'))->rules(['required', 'max:200']);
    }
}
