<?php

declare(strict_types=1);

namespace Laraloop\Details\Entries;

use Illuminate\Database\Eloquent\Model;
use Laraloop\Support\Concerns\FormatsText;
use Laraloop\Support\TimeValue;

class TimeEntry extends Entry
{
    use FormatsText;

    public function type(): string
    {
        return 'time';
    }

    /** @return array<string, mixed> */
    public function content(Model $record): array
    {
        $value = $this->resolveValue($record);
        $prepared = TimeValue::read($value);

        return ['text' => $this->formattedText($value, $record, fn () => $prepared), 'datetime' => $prepared];
    }
}
