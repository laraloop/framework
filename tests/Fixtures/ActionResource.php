<?php

namespace Laraloop\Tests\Fixtures;

class ActionResource extends QueryResource
{
    protected static string $key = 'tests:actions';

    protected static string $slug = 'actions';

    public static array $definitions = [];

    public function actions(): array
    {
        return self::$definitions;
    }
}
