<?php

declare(strict_types=1);

namespace Laraloop\Tables\Columns;

use Illuminate\Database\Eloquent\Model;
use Laraloop\Support\Concerns\FormatsText;
use Laraloop\Support\Concerns\HasTimezone;
use Laraloop\Support\DateTimeValue;

class DateTimeColumn extends Column
{
    use FormatsText;
    use HasTimezone;

    public function type(): string
    {
        return 'date-time';
    }

    /** @return array<string, mixed> */
    public function cellData(Model $record): array
    {
        $value = $this->resolveValue($record);
        $prepared = DateTimeValue::read($value)?->setTimezone($this->resolvedTimezone());

        $prepared?->locale(app()->getLocale());

        return ['text' => $this->formattedText($value, $record, fn () => $prepared?->translatedFormat('j F Y, H:i:s')), 'datetime' => $prepared?->format('Y-m-d\TH:i:sP')];
    }
}
