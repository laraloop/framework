<?php

declare(strict_types=1);

namespace Laraloop\Tables\Columns;

use Illuminate\Database\Eloquent\Model;
use Laraloop\Support\Concerns\PresentsTimestamp;

class TimestampColumn extends Column
{
    use PresentsTimestamp;

    public function cellData(Model $record): array
    {
        return $this->timestampContent($this->resolveValue($record));
    }
}
