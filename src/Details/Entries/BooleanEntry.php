<?php

declare(strict_types=1);

namespace Laraloop\Details\Entries;

use Illuminate\Database\Eloquent\Model;

class BooleanEntry extends Entry
{
    public function type(): string
    {
        return 'boolean';
    }

    /** @return array<string, mixed> */
    public function content(Model $record): array
    {
        $value = $this->resolveValue($record);

        return ['value' => $value === null ? null : (bool) $value];
    }
}
