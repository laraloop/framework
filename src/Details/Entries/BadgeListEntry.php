<?php

declare(strict_types=1);

namespace Laraloop\Details\Entries;

use Illuminate\Database\Eloquent\Model;
use Laraloop\Support\Concerns\PresentsBadgeList;

class BadgeListEntry extends Entry
{
    use PresentsBadgeList;

    public function content(Model $record): array
    {
        return $this->badgeListContent($this->resolveValue($record));
    }
}
