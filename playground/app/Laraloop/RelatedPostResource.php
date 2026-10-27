<?php

declare(strict_types=1);

namespace App\Laraloop;

use App\Models\DetailPost;
use Laraloop\Relations\HasMany;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Table;

/** The example is registered only in the isolated browser Panel. */
class RelatedPostResource extends ExtendedPostResource
{
    protected static string $key = 'app:resource:related-posts';

    protected static string $slug = 'related-posts';

    protected static string $model = DetailPost::class;

    public function label(): string
    {
        return __('Related posts');
    }

    public function relations(): array
    {
        return [
            HasMany::make('comments')->label(__('Comments'))->resource(CommentResource::class, registration: 'moderation')
                ->query(fn ($query) => $query->where('approved', true))
                ->table(fn (Table $table): Table => $table->defaultSort('body')->pagination(default: 10, options: [10, 25, 50])),
            HasMany::make('attachments')->label(__('Attachment metadata'))->resource(AttachmentResource::class),
            HasMany::make('unreviewedComments')->label(__('Comments awaiting review'))->resource(CommentResource::class, registration: 'moderation')
                ->table(Table::make()->columns([TextColumn::make('body')->label(__('Comment'))->sortable()])),
        ];
    }
}
