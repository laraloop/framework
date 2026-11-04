<?php

declare(strict_types=1);

namespace Laraloop\Tables\Columns;

use Illuminate\Database\Eloquent\Model;
use Laraloop\Support\Concerns\PresentsBadge;

class BadgeColumn extends Column
{
    use PresentsBadge;

    public function cellData(Model $record): array
    {
        return $this->badgeContent($this->resolveValue($record), $record);
    }
}
