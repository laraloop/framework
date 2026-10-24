<?php

declare(strict_types=1);

namespace Laraloop\Tables\Columns;

use Illuminate\Database\Eloquent\Model;
use Laraloop\Support\Concerns\FormatsText;

class TextColumn extends Column
{
    use FormatsText;

    public function type(): string
    {
        return 'text';
    }

    /** @return array<string, mixed> */
    public function cellData(Model $record): array
    {
        $value = $this->resolveValue($record);

        return ['text' => $this->formattedText($value, $record, fn () => $value === null ? null : (string) $value)];
    }
}
