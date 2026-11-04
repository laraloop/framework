<?php

namespace Laraloop\Tests\Fixtures;

use Laraloop\Tables\Columns\BelongsToManyColumn;

class SpecialRelationColumn extends BelongsToManyColumn
{
    public function type(): string
    {
        return 'special-related';
    }
}
