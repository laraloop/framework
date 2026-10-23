<?php

namespace Laraloop\Tests\Fixtures;

class RoutePost extends Post
{
    protected $table = 'posts';

    public function getRouteKeyName(): string
    {
        return 'title';
    }
}
