<?php

declare(strict_types=1);

namespace App\Laraloop;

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
        return __('Extended posts');
    }

    public function detail(): Detail
    {
        return Detail::make()->actions([EditAction::make()->icon('laraloop:edit'), PostActions::feature(), PostActions::publish()->primary(), PostActions::remove()])->schema([
            Grid::make()->columns(['minWidth' => 320, 'max' => 2])->schema([
                Section::make('content')->label(__('Content'))->description(__('Post content information'))->schema([
                    TextEntry::make('title')->label(__('Title')),
                ]),
                Section::make('publication')->label(__('Publication'))->schema([
                    PostStatusEntry::make('status')->label(__('Status')),
                    DateEntry::make('published_on')->label(__('Published on')),
                    BooleanEntry::make('is_featured')->label(__('Featured')),
                ]),
            ]),
        ]);
    }

    protected function statusFilter(): SelectFilter
    {
        return SegmentedSelectFilter::make('status')->label(__('Status'))->options(['draft' => __('Draft'), 'published' => __('Published')])->operators([Operator::IS, Operator::IS_NOT]);
    }

    protected function titleField(): Text
    {
        return ParagraphTitle::make('title')->label(__('Title'))->rules(['required', 'max:200']);
    }
}
