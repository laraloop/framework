<?php

declare(strict_types=1);

namespace Laraloop\Tables\Columns;

use Illuminate\Database\Eloquent\Model;
use Laraloop\Support\Concerns\PresentsBadgeList;

class BadgeListColumn extends Column
{
    use PresentsBadgeList;

    public function cellData(Model $record): array
    {
        return $this->badgeListContent($this->resolveValue($record));
    }
}
