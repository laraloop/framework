<?php

declare(strict_types=1);

namespace Laraloop\Details\Entries;

use Illuminate\Database\Eloquent\Model;
use Laraloop\Support\Concerns\FormatsText;
use Laraloop\Support\NumberValue;

class NumberEntry extends Entry
{
    use FormatsText;

    public function type(): string
    {
        return 'number';
    }

    /** @return array<string, mixed> */
    public function content(Model $record): array
    {
        $value = $this->resolveValue($record);

        return ['text' => $this->formattedText($value, $record, fn () => NumberValue::text($value))];
    }
}
