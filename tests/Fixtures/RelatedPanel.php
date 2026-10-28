<?php

namespace Laraloop\Tests\Fixtures;

use Laraloop\Panels\Panel;

class RelatedPanel extends Panel
{
    protected static string $key = 'tests:related';

    protected static string $path = 'related';

    public function label(): string
    {
        return 'Related';
    }

    public function resources(): array
    {
        return [RelatedParentResource::make()->query(fn ($q, $r) => $q->where('user_id', $r->user()->id)),
            RelatedResource::make()->query(fn ($q, $r) => $q->where('tenant', $r->user()->id)->withoutGlobalScope('hidden'))->indexQuery(fn ($q) => $q->whereRaw('0 = 1')),
            SoftRelatedResource::make()->query(fn ($q, $r) => $q->where('tenant', $r->user()->id)->withoutGlobalScope('hidden')),
            RelationResource::make('target')->query(fn ($q, $r) => $q->where('user_id', $r->user()->id))];
    }
}
