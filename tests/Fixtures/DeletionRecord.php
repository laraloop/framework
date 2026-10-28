<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Database\Eloquent\SoftDeletes;

class DeletionRecord extends RelationPost
{
    use SoftDeletes;

    public const DELETED_AT = 'removed_at';

    protected static function booted(): void
    {
        static::addGlobalScope('visible', fn ($query) => $query->where('is_featured', false));
        static::addGlobalScope('retired', fn ($query) => $query->where('status', '!=', 'retired'));
    }
}
