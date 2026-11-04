<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Database\Eloquent\SoftDeletes;

class SoftRelationTag extends RelationTag
{
    use SoftDeletes;
}
