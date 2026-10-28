<?php

namespace Laraloop\Tests\Fixtures;

use Laraloop\Actions\CreateAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Tables\Columns\DateColumn;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Filters\BooleanFilter;
use Laraloop\Tables\Filters\DateRangeFilter;
use Laraloop\Tables\Filters\Operator;
use Laraloop\Tables\Filters\SelectFilter;
use Laraloop\Tables\Table;

class QueryResource extends PostResource
{
    protected static string $key = 'tests:query';

    protected static string $slug = 'query';

    public function icon(): ?string
    {
        return 'app:posts';
    }

    public function table(): Table
    {
        return Table::make()->standaloneActions([CreateAction::make()])->rowActions([ViewAction::make(), EditAction::make()])->columns([TextColumn::make('title')->sortable(), DateColumn::make('published_on')->sortable(), TextColumn::make('status')])
            ->searchable(['title', 'creation_note'])->defaultSort('title', 'desc')->filters([
                SelectFilter::make('status')->label('Status')->options(['draft' => 'Draft', 'published' => 'Published'])->operators([Operator::IS, Operator::IS_NOT, Operator::IS_ONE_OF, Operator::IS_NOT_ONE_OF]),
                BooleanFilter::make('is_featured')->label('Featured'),
                SelectFilter::make('creation_note')->options(['note' => 'Note'])->operators([Operator::IS, Operator::IS_NOT, Operator::IS_ONE_OF, Operator::IS_NOT_ONE_OF, Operator::IS_NULL, Operator::IS_NOT_NULL]),
                DateRangeFilter::make('published_on')->label('Published on')->operators([Operator::BETWEEN, Operator::NOT_BETWEEN, Operator::IS_NULL, Operator::IS_NOT_NULL]),
                BooleanFilter::make('special')->applyUsing(function ($query, bool $value) {
                    $query->where('is_featured', $value)->orWhere('status', 'published');
                }),
            ]);
    }
}
