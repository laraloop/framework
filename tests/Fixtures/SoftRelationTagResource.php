<?php

namespace Laraloop\Tests\Fixtures;

class SoftRelationTagResource extends RelationTagResource
{
    protected static string $key = 'tests:soft-relation-tags';

    protected static string $slug = 'soft-tags';

    protected static string $model = SoftRelationTag::class;
}
