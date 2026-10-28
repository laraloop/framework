<?php

declare(strict_types=1);

namespace App\Laraloop;

use Laraloop\Actions\ViewAction;
use Laraloop\Relations\HasMany;
use Laraloop\Tables\Table;

class RelatedTablesPostResource extends RelatedPostResource
{
    protected static string $key = 'app:resource:related-table-posts';

    protected static string $slug = 'related-table-posts';

    public function label(): string
    {
        return __('Related table posts');
    }

    public function relations(): array
    {
        return [
            HasMany::make('comments')->label(__('Comments'))->resource(CommentResource::class, 'moderation')
                ->table(fn (Table $table): Table => $table->defaultSort('body')->pagination(10, [10, 25, 50])),
            HasMany::make('unreviewedComments')->label(__('Awaiting review'))->resource(CommentResource::class, 'moderation')
                ->table(fn (Table $table): Table => $table->standaloneActions([])->rowActions([ViewAction::make()->icon('laraloop:view')->iconButton()])->bulkActions([])->searchable([])->filters([])->pagination(10, [10, 25])),
            HasMany::make('notes')->label(__('Notes'))->resource(NoteResource::class),
        ];
    }
}
