<?php

declare(strict_types=1);

namespace App\Laraloop\DetailExamples;

use App\Laraloop\CommentResource;
use App\Laraloop\FormExamples\DialogPostResource;
use Laraloop\Actions\CreateAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Details\Detail;
use Laraloop\Details\Entries\BooleanEntry;
use Laraloop\Details\Entries\TextEntry;
use Laraloop\Layouts\Card;
use Laraloop\Layouts\Grid;
use Laraloop\Relations\HasMany;
use Laraloop\Tables\Filters\Operator;
use Laraloop\Tables\Filters\SelectFilter;
use Laraloop\Tables\Table;

/** Shares the existing Form, records and policies with page/Dialog examples. */
class PanelPostResource extends DialogPostResource
{
    protected static string $key = 'app:resource:panel-posts';

    protected static string $slug = 'panel-posts';

    public function label(): string
    {
        return __('Panel posts');
    }

    public function table(): Table
    {
        return parent::table()->standaloneActions([CreateAction::make()->panel()->icon('laraloop:create')])
            ->rowActions([ViewAction::make()->panel()->icon('laraloop:view')->iconButton(), EditAction::make()->panel()->icon('laraloop:edit')])->rowAction('view');
    }

    protected function statusFilter(): SelectFilter
    {
        return parent::statusFilter()->operators([Operator::IS_ONE_OF, Operator::IS_NOT, Operator::IS, Operator::IS_NOT_ONE_OF]);
    }

    public function detail(): Detail
    {
        return parent::detail()->schema([Card::make()->schema([Grid::make()->columns(['minWidth' => 240, 'max' => 2])->schema([
            TextEntry::make('title')->label(__('Title')),
            TextEntry::make('status')->label(__('Status')),
            BooleanEntry::make('is_featured')->label(__('Featured')),
        ])])]);
    }

    public function relations(): array
    {
        return [HasMany::make('comments')->label(__('Comments'))->resource(CommentResource::class, 'moderation')
            ->table(fn (Table $table): Table => $table->standaloneActions([CreateAction::make()->panel()])
                ->rowActions([ViewAction::make()->panel(), EditAction::make()->panel()])->rowAction('edit')->defaultSort('body')->pagination(10, [10, 25, 50]))];
    }
}
