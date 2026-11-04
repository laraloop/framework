<?php

declare(strict_types=1);

namespace Laraloop\Details\Entries;

use Illuminate\Database\Eloquent\Model;
use Laraloop\Support\Concerns\PresentsLink;

class LinkEntry extends Entry
{
    use PresentsLink;

    public function content(Model $record): array
    {
        return $this->linkContent($this->resolveValue($record), $record);
    }
}
