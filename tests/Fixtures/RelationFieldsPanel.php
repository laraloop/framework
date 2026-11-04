<?php

namespace Laraloop\Tests\Fixtures;

use Laraloop\Panels\Panel;

class RelationFieldsPanel extends Panel
{
    protected static string $key = 'tests:relation-fields';

    protected static string $path = 'relations';

    public function label(): string
    {
        return 'Relations';
    }

    public function resources(): array
    {
        return [RelationFieldResource::make()->query(fn ($q, $r) => $q->where('user_id', $r->user()->id)),
            RelationTagResource::make('target')->query(function ($q, $r) {
                $q->where('tenant', $r->user()->id);
                if (RelationFieldsProvider::$targetQuery !== null) {
                    (RelationFieldsProvider::$targetQuery)($q);
                }
            })->indexQuery(fn ($q) => $q->whereRaw('0=1')),
            RelationTagResource::make('other')->routeSlug('other-tags'),
            SoftRelationTagResource::make()->query(function ($q, $r) {
                $q->where('tenant', $r->user()->id);
                if (RelationFieldsProvider::$targetQuery !== null) {
                    (RelationFieldsProvider::$targetQuery)($q);
                }
            })];
    }
}
