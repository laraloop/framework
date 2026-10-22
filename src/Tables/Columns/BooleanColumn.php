<?php

declare(strict_types=1);

namespace Laraloop\Tables\Columns;

use Illuminate\Database\Eloquent\Model;

class BooleanColumn extends Column
{
    public function type(): string
    {
        return 'boolean';
    }

    /** @return array<string, mixed> */
    public function cellData(Model $record): array
    {
        $value = $this->resolveValue($record);

        return ['value' => $value === null ? null : (bool) $value];
    }
}
