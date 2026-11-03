<?php

declare(strict_types=1);

namespace App\Laraloop\Resources\Posts;

use App\Laraloop\Actions\PostActions;
use App\Laraloop\Entries\PostStatusEntry;
use App\Laraloop\Fields\ParagraphTitle;
use App\Laraloop\Filters\SegmentedSelectFilter;
use Laraloop\Actions\EditAction;
use Laraloop\Details\Detail;
use Laraloop\Details\Entries\BooleanEntry;
use Laraloop\Details\Entries\DateEntry;
use Laraloop\Details\Entries\TextEntry;
use Laraloop\Forms\Fields\Text;
use Laraloop\Layouts\Grid;
use Laraloop\Layouts\Section;
use Laraloop\Tables\Filters\Operator;
use Laraloop\Tables\Filters\SelectFilter;

class ExtendedPostResource extends PostResource
{
    protected static string $key = 'app:resource:extended-posts';

    protected static string $slug = 'extended-posts';

    public function label(): string
    {
        return __('demo.extended_posts');
    }

    public function detail(): Detail
    {
        return Detail::make()->actions([EditAction::make()->icon('laraloop:edit'), PostActions::feature(), PostActions::publish()->primary(), PostActions::remove()])->schema([
            Grid::make()->columns(['minWidth' => 320, 'max' => 2])->schema([
                Section::make('content')->label(__('demo.content'))->description(__('demo.post_content_information'))->schema([
                    TextEntry::make('title')->label(__('demo.title')),
                ]),
                Section::make('publication')->label(__('demo.publication'))->schema([
                    PostStatusEntry::make('status')->label(__('demo.status')),
                    DateEntry::make('published_on')->label(__('demo.published_on')),
                    BooleanEntry::make('is_featured')->label(__('demo.featured')),
                ]),
            ]),
        ]);
    }

    protected function statusFilter(): SelectFilter
    {
        return SegmentedSelectFilter::make('status')->label(__('demo.status'))->options(['draft' => __('demo.draft'), 'published' => __('demo.published')])->operators([Operator::IS, Operator::IS_NOT])->quickFilter();
    }

    protected function titleField(): Text
    {
        return ParagraphTitle::make('title')->label(__('demo.title'))->rules(['required', 'max:200']);
    }
}
