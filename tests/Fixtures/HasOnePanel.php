<?php

namespace Laraloop\Tests\Fixtures;

use Laraloop\Panels\Panel;

class HasOnePanel extends Panel
{
    protected static string $key = 'tests:has-one';

    protected static string $path = 'has-one';

    public function label(): string
    {
        return 'HasOne';
    }

    public function resources(): array
    {
        return [HasOneParentResource::make()->query(fn ($q, $r) => $q->where('user_id', $r->user()->id)),
            RelatedResource::make()->query(fn ($q, $r) => $q->where('tenant', $r->user()->id))->indexQuery(fn ($q) => $q->whereRaw('0 = 1')),
            SoftRelatedResource::make(),
            RelationResource::make('target')->query(fn ($q, $r) => $q->where('user_id', $r->user()->id))];
    }
}
