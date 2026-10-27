<?php

namespace Laraloop\Tests\Fixtures;

use Laraloop\Panels\Panel;

class LookupPanel extends Panel
{
    protected static string $key = 'tests:lookup';

    protected static string $path = 'lookup';

    public function label(): string
    {
        return 'Lookup';
    }

    public function resources(): array
    {
        return [LookupResource::make()->query(fn ($q, $r) => $q->where('tenant', $r->user()->id)),
            RelationResource::make('target')->query(fn ($q, $r) => $q->where('user_id', $r->user()->id))->indexQuery(fn ($q) => $q->whereRaw('0 = 1')),
            RelationResource::make('other')->routeSlug('other-posts'), PostResource::make()];
    }
}
