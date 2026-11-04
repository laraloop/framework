<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Database\Eloquent\SoftDeletes;

class UploadRecord extends Post
{
    use SoftDeletes;

    protected $table = 'posts';

    protected function casts(): array
    {
        return [...parent::casts(), 'cover' => 'array', 'tags' => 'array', 'attachment_size' => 'integer', 'quantity' => 'integer'];
    }
}
