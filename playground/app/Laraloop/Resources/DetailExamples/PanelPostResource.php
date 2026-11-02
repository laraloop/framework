<?php

declare(strict_types=1);

namespace App\Laraloop\Resources\DetailExamples;

use App\Laraloop\Resources\FormExamples\DialogPostResource;
use App\Laraloop\Resources\Posts\PostResource;
use App\Laraloop\Resources\Relations\CommentResource;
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
    protected static ?string $titleAttribute = 'title';

    protected static string $key = 'app:resource:panel-posts';

    protected static string $slug = 'panel-posts';

    public function label(): string
    {
        return __('demo.panel_posts');
    }

    public function table(): Table
    {
        $table = parent::table();
        // Reuse the ordinary commands to demonstrate placement without another execution path.
        $standalone = (new PostResource)->table()->getStandaloneActions();
        $standalone['new-draft']->placement('inline', 'menu');
        $bulk = $table->getBulkActions();
        $bulk['feature-selected']->placement('menu', 'inline');

        return $table->standaloneActions([CreateAction::make()->panel()->icon('laraloop:create'), $standalone['new-draft'], $standalone['open-host']])
            ->bulkActions(array_values($bulk))
            ->rowActions([ViewAction::make('inspect')->panel()->icon('laraloop:view')->iconButton(), EditAction::make()->panel()->icon('laraloop:edit')->placement('menu', 'inline')])->rowAction('inspect');
    }

    protected function statusFilter(): SelectFilter
    {
        return parent::statusFilter()->operators([Operator::IS_ONE_OF, Operator::IS_NOT, Operator::IS, Operator::IS_NOT_ONE_OF]);
    }

    public function detail(): Detail
    {
        return parent::detail()->schema([Card::make()->schema([Grid::make()->columns(['minWidth' => 240, 'max' => 2])->schema([
            TextEntry::make('title')->label(__('demo.title')),
            TextEntry::make('status')->label(__('demo.status')),
            BooleanEntry::make('is_featured')->label(__('demo.featured')),
        ])])]);
    }

    public function relations(): array
    {
        return [HasMany::make('comments')->label(__('demo.comments'))->resource(CommentResource::class, 'moderation')
            ->table(fn (Table $table): Table => $table->standaloneActions([CreateAction::make()->panel()])
                ->rowActions([ViewAction::make()->panel(), EditAction::make()->panel()])->rowAction('edit')->defaultSort('body')->pagination(10, [10, 25, 50]))];
    }
}
