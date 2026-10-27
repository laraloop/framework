<?php

declare(strict_types=1);

namespace App\Models;

/** Uses a distinct route key in the isolated relation example. */
class DetailPost extends Post
{
    protected $table = 'posts';

    public function getRouteKeyName(): string
    {
        return 'title';
    }
}
