<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Database\Eloquent\SoftDeletes;

class SoftRelatedComment extends LookupComment
{
    use SoftDeletes;
}
