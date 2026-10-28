<?php

namespace Laraloop\Tests\Fixtures;

use Laraloop\Relations\HasMany;

class RelatedParentResource extends RelationResource
{
    protected static string $key = 'tests:related-parent';

    protected static string $slug = 'parents';

    protected static string $model = RelatedParent::class;

    public function relations(): array
    {
        return self::$definitions ?? [HasMany::make('comments')->label('Comments')->resource(RelatedResource::class)->query(fn ($q) => $q->where('body', '!=', 'filtered')),
            HasMany::make('otherComments')->resource(RelatedResource::class)->table(fn ($table) => $table->standaloneActions([])->rowActions([])->bulkActions([]))];
    }
}
