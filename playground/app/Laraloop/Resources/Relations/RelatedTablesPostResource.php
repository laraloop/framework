<?php

declare(strict_types=1);

namespace App\Laraloop\Resources\Relations;

use App\Laraloop\Resources\Notes\NoteResource;
use Laraloop\Actions\ViewAction;
use Laraloop\Relations\HasMany;
use Laraloop\Tables\Table;

class RelatedTablesPostResource extends RelatedPostResource
{
    protected static string $key = 'app:resource:related-table-posts';

    protected static string $slug = 'related-table-posts';

    public function label(): string
    {
        return __('demo.related_table_posts');
    }

    public function relations(): array
    {
        return [
            HasMany::make('comments')->label(__('demo.comments'))->resource(CommentResource::class, 'moderation')
                ->table(fn (Table $table): Table => $table->defaultSort('body')->pagination(10, [10, 25, 50])),
            HasMany::make('unreviewedComments')->label(__('demo.awaiting_review'))->resource(CommentResource::class, 'moderation')
                ->table(fn (Table $table): Table => $table->standaloneActions([])->rowActions([ViewAction::make()->icon('laraloop:view')->iconButton()])->bulkActions([])->searchable([])->filters([])->pagination(10, [10, 25])),
            HasMany::make('notes')->label(__('demo.notes'))->resource(NoteResource::class),
        ];
    }
}
