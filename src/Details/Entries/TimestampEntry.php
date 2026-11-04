<?php

declare(strict_types=1);

namespace Laraloop\Details\Entries;

use Illuminate\Database\Eloquent\Model;
use Laraloop\Support\Concerns\PresentsTimestamp;

class TimestampEntry extends Entry
{
    use PresentsTimestamp;

    public function content(Model $record): array
    {
        return $this->timestampContent($this->resolveValue($record));
    }
}
