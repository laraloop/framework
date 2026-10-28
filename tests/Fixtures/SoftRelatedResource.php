<?php

namespace Laraloop\Tests\Fixtures;

class SoftRelatedResource extends RelatedResource
{
    protected static string $key = 'tests:soft-related';

    protected static string $slug = 'soft-comments';

    protected static string $model = SoftRelatedComment::class;
}
