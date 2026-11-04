<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Database\Eloquent\Relations\HasMany;

class UploadParent extends Post
{
    protected $table = 'posts';

    public function uploads(): HasMany
    {
        return $this->hasMany(UploadRecord::class, 'post_id');
    }
}
