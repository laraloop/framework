<?php

declare(strict_types=1);

namespace Laraloop\Forms\Fields;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Laraloop\Forms\Fields\Concerns\HasTemporalLimits;
use Laraloop\Forms\FormContext;
use Laraloop\Support\Concerns\HasTimezone;
use Laraloop\Support\DateTimeValue;

class DateTime extends Field
{
    use HasTemporalLimits;
    use HasTimezone;

    private bool $hasSeconds = true;

    private string $hourFormat = '12h';

    private int $timeIncrement = 1;

    private ?int $timeOptionInterval = null;

    public function type(): string
    {
        return 'date-time';
    }

    public function hasSeconds(bool $hasSeconds = true): static
    {
        $this->hasSeconds = $hasSeconds;

        return $this;
    }

    public function hourFormat(string $hourFormat): static
    {
        $this->hourFormat = $hourFormat;

        return $this;
    }

    public function timeIncrement(int $timeIncrement): static
    {
        $this->timeIncrement = $timeIncrement;

        return $this;
    }

    public function timeOptionInterval(?int $timeOptionInterval): static
    {
        $this->timeOptionInterval = $timeOptionInterval;

        return $this;
    }

    private function normalize(mixed $value): string
    {
        return DateTimeValue::local($value, $this->resolvedTimezone())->format('Y-m-d\TH:i:s');
    }

    protected function props(?FormContext $context = null): array
    {
        if (! in_array($this->hourFormat, ['12h', '24h'], true)) {
            throw new InvalidArgumentException('Invalid temporal hour format.');
        }
        if (! in_array($this->timeIncrement, [1, 5, 10, 15, 30], true) || ($this->timeOptionInterval !== null && ! in_array($this->timeOptionInterval, [5, 10, 15, 30, 60], true))) {
            throw new InvalidArgumentException('Invalid date-time increment or option interval.');
        }

        return [...$this->temporalProps($this->normalize(...)), 'hasSeconds' => $this->hasSeconds, 'hourFormat' => $this->hourFormat, 'timeIncrement' => $this->timeIncrement, 'timeOptionInterval' => $this->timeOptionInterval, 'timezone' => $this->resolvedTimezone()];
    }

    protected function structuralRules(?FormContext $context = null): array
    {
        return $this->temporalRules($this->normalize(...), 'Y-m-d\TH:i:s', $this->props($context));
    }

    public function prepareValue(mixed $value): ?string
    {
        return DateTimeValue::read($value)?->setTimezone($this->resolvedTimezone())->format('Y-m-d\TH:i:s');
    }

    public function fill(Model $record, mixed $value): void
    {
        if ($value === null) {
            $record->setAttribute($this->name, null);

            return;
        }
        $normalized = $this->normalize($value);
        // Preserve fractions and the original instant of an unchanged repeated local hour.
        if ($normalized !== $this->resolve($record)) {
            $record->setAttribute($this->name, DateTimeValue::local($value, $this->resolvedTimezone())->setTimezone(DateTimeValue::timezone()));
        }
    }
}
