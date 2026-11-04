<?php

declare(strict_types=1);

namespace Laraloop\Tables\Columns;

use Illuminate\Database\Eloquent\Model;
use Laraloop\Support\Concerns\PresentsLink;

class LinkColumn extends Column
{
    use PresentsLink;

    public function cellData(Model $record): array
    {
        return $this->linkContent($this->resolveValue($record), $record);
    }
}
