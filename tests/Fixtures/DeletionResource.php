<?php

namespace Laraloop\Tests\Fixtures;

use Laraloop\Actions\Action;
use Laraloop\Actions\DeleteAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ForceDeleteAction;
use Laraloop\Actions\RestoreAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Relations\HasMany;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Filters\SelectFilter;
use Laraloop\Tables\Filters\TrashedFilter;
use Laraloop\Tables\Table;

class DeletionResource extends PostResource
{
    protected static string $key = 'tests:deletion';

    protected static string $slug = 'records';

    protected static string $model = DeletionRecord::class;

    public static ?array $definitions = null;

    public function actions(): array
    {
        return self::$definitions ?? [ViewAction::make(), EditAction::make(),
            DeleteAction::make()->onPages('index', 'detail', 'edit'), RestoreAction::make(), ForceDeleteAction::make()->onPages('index', 'detail', 'edit'),
            Action::make('custom')->authorize('update')->action(fn () => null),
            DeleteAction::make('delete-many')->bulk(), RestoreAction::make('restore-many')->bulk(), ForceDeleteAction::make('force-many')->bulk()];
    }

    public function table(): Table
    {
        return Table::make()->columns([TextColumn::make('title')->sortable(), TextColumn::make('comments_count')])
            ->searchable(['title'])->filters([TrashedFilter::make(), SelectFilter::make('status')->options(['draft' => 'Draft', 'published' => 'Published'])])->pagination(10);
    }

    public function relations(): array
    {
        return [HasMany::make('comments')->resource(CommentResource::class)];
    }
}
