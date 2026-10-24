<?php

declare(strict_types=1);

namespace Laraloop\Details\Entries;

use Illuminate\Database\Eloquent\Model;
use Laraloop\Support\Concerns\FormatsText;
use Laraloop\Support\DateValue;

class DateEntry extends Entry
{
    use FormatsText;

    public function type(): string
    {
        return 'date';
    }

    /** @return array<string, mixed> */
    public function content(Model $record): array
    {
        $value = $this->resolveValue($record);

        return ['text' => $this->formattedText($value, $record, fn () => DateValue::text($value)), 'datetime' => DateValue::iso($value)];
    }
}
