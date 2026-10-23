<?php

declare(strict_types=1);

namespace App\Laraloop;

use App\Models\Post;
use Laraloop\Details\Detail;
use Laraloop\Details\Entries\BooleanEntry;
use Laraloop\Details\Entries\DateEntry;
use Laraloop\Details\Entries\TextEntry;
use Laraloop\Forms\Fields\Checkbox;
use Laraloop\Forms\Fields\Date;
use Laraloop\Forms\Fields\Select;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Resources\Resource;
use Laraloop\Tables\Columns\BooleanColumn;
use Laraloop\Tables\Columns\DateColumn;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Filters\BooleanFilter;
use Laraloop\Tables\Filters\DateRangeFilter;
use Laraloop\Tables\Filters\SelectFilter;
use Laraloop\Tables\Table;

class PostResource extends Resource
{
    protected static string $key = 'app:resource:posts';

    protected static string $slug = 'posts';

    protected static string $model = Post::class;

    public function label(): string
    {
        return __('Posts');
    }

    public function table(): Table
    {
        return Table::make()->columns([
            TextColumn::make('title')->label(__('Title'))->sortable(),
            TextColumn::make('status')->label(__('Status'))->formatUsing(fn ($value) => $value === 'published' ? __('Published') : __('Draft')),
            DateColumn::make('published_on')->label(__('Published on'))->sortable(),
            BooleanColumn::make('is_featured')->label(__('Featured')),
        ])->searchable(['title'])->defaultSort('title')->filters([
            $this->statusFilter(),
            BooleanFilter::make('is_featured')->label(__('Featured')),
            DateRangeFilter::make('published_on')->label(__('Published on'))->operators(['between', 'not_between', 'is_null', 'is_not_null']),
        ]);
    }

    protected function statusFilter(): SelectFilter
    {
        return SelectFilter::make('status')->label(__('Status'))->options(['draft' => __('Draft'), 'published' => __('Published')])->operators(['is', 'is_not', 'is_one_of', 'is_not_one_of']);
    }

    public function form(FormContext $context): Form
    {
        return Form::make()->fields([
            $this->titleField(),
            Select::make('status')->label(__('Status'))->options(['draft' => __('Draft'), 'published' => __('Published')])->rules(['required']),
            Date::make('published_on')->label(__('Published on'))->rules(['nullable']),
            Checkbox::make('is_featured')->label(__('Featured')),
        ]);
    }

    protected function titleField(): Text
    {
        return Text::make('title')->label(__('Title'))->rules(['required', 'max:200']);
    }

    public function detail(): Detail
    {
        return Detail::make()->entries([
            TextEntry::make('title')->label(__('Title')),
            TextEntry::make('status')->label(__('Status'))->formatUsing(fn ($value) => $value === 'published' ? __('Published') : __('Draft')),
            DateEntry::make('published_on')->label(__('Published on')),
            BooleanEntry::make('is_featured')->label(__('Featured')),
        ]);
    }
}
