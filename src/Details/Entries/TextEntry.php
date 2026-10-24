<?php

declare(strict_types=1);

namespace Laraloop\Details\Entries;

use Illuminate\Database\Eloquent\Model;
use Laraloop\Support\Concerns\FormatsText;

class TextEntry extends Entry
{
    use FormatsText;

    public function type(): string
    {
        return 'text';
    }

    /** @return array<string, mixed> */
    public function content(Model $record): array
    {
        $value = $this->resolveValue($record);

        return ['text' => $this->formattedText($value, $record, fn () => $value === null ? null : (string) $value)];
    }
}
