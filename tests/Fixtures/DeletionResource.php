<?php

namespace Laraloop\Tests\Fixtures;

use Laraloop\Actions\Action;
use Laraloop\Actions\DeleteAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ForceDeleteAction;
use Laraloop\Actions\RestoreAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Details\Detail;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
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

    public static ?array $bulk = null;

    public function table(): Table
    {
        return Table::make()->rowActions([ViewAction::make(), EditAction::make(), DeleteAction::make(), RestoreAction::make(), ForceDeleteAction::make(), Action::make('custom')->authorize('update')->action(fn () => null)])->bulkActions(self::$bulk ?? [DeleteAction::make('delete-many'), RestoreAction::make('restore-many'), ForceDeleteAction::make('force-many')])->columns([TextColumn::make('title')->sortable(), TextColumn::make('comments_count')])
            ->searchable(['title'])->filters([TrashedFilter::make(), SelectFilter::make('status')->options(['draft' => 'Draft', 'published' => 'Published'])])->pagination(10);
    }

    public function detail(): Detail
    {
        return parent::detail()->actions([EditAction::make(), DeleteAction::make(), RestoreAction::make(), ForceDeleteAction::make(), Action::make('custom')->authorize('update')->action(fn () => null)]);
    }

    public function editForm(FormContext $context): Form
    {
        return parent::editForm($context)->actions([DeleteAction::make(), ForceDeleteAction::make()]);
    }

    public function relations(): array
    {
        return [HasMany::make('comments')->resource(CommentResource::class)];
    }
}
