<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Comment extends Model
{
    protected $guarded = [];

    public $timestamps = false;

    public function post(): BelongsTo
    {
        return $this->belongsTo(RelationPost::class, 'parent_title', 'title');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
