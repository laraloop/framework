<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    protected $guarded = [];

    protected $attributes = ['status' => 'draft', 'is_featured' => false];

    protected function casts(): array
    {
        return ['published_on' => 'date', 'is_featured' => 'boolean'];
    }
}
