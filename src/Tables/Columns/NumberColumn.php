<?php

declare(strict_types=1);

namespace Laraloop\Tables\Columns;

use Illuminate\Database\Eloquent\Model;
use Laraloop\Support\Concerns\FormatsText;
use Laraloop\Support\NumberValue;

class NumberColumn extends Column
{
    use FormatsText;

    public function type(): string
    {
        return 'number';
    }

    /** @return array<string, mixed> */
    public function cellData(Model $record): array
    {
        $value = $this->resolveValue($record);

        return ['text' => $this->formattedText($value, $record, fn () => NumberValue::text($value))];
    }
}
