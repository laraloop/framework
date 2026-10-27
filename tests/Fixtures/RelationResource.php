<?php

namespace Laraloop\Tests\Fixtures;

use Laraloop\Details\Detail;
use Laraloop\Relations\HasMany;
use Laraloop\Tables\Table;

class RelationResource extends PostResource
{
    protected static string $key = 'tests:relations';

    protected static string $slug = 'relation-posts';

    protected static string $model = RelationPost::class;

    public static ?array $definitions = null;

    public static int $detailCalls = 0;

    public static int $relationCalls = 0;

    public function relations(): array
    {
        self::$relationCalls++;

        return self::$definitions ?? [
            HasMany::make('comments')->label('Comments')->resource(CommentResource::class, 'moderation')
                ->query(fn ($q) => $q->where(fn ($nested) => $nested->where('approved', true)->orWhere('body', 'local-or'))),
            HasMany::make('otherComments')->label('Other comments')->resource(CommentResource::class, 'moderation')
                ->table(fn (Table $table) => $table->pagination(25, [10, 25])),
        ];
    }

    public function detail(): Detail
    {
        self::$detailCalls++;

        return parent::detail();
    }
}
