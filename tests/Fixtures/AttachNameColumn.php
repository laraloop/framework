<?php

namespace Laraloop\Tests\Fixtures;

use Laraloop\Tables\Columns\TextColumn;

class AttachNameColumn extends TextColumn
{
    public function type(): string
    {
        return 'test:attach-name';
    }
}
