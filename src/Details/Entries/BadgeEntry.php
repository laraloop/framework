<?php

declare(strict_types=1);

namespace Laraloop\Details\Entries;

use Illuminate\Database\Eloquent\Model;
use Laraloop\Support\Concerns\PresentsBadge;

class BadgeEntry extends Entry
{
    use PresentsBadge;

    public function content(Model $record): array
    {
        return $this->badgeContent($this->resolveValue($record), $record);
    }
}
