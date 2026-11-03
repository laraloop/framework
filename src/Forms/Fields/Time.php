<?php

declare(strict_types=1);

namespace Laraloop\Forms\Fields;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Laraloop\Forms\Fields\Concerns\HasTemporalLimits;
use Laraloop\Forms\FormContext;
use Laraloop\Support\TimeValue;

class Time extends Field
{
    use HasTemporalLimits;

    private bool $hasSeconds = true;

    private string $hourFormat = '12h';

    private int $increment = 1;

    public function type(): string
    {
        return 'time';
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

    public function increment(int $increment): static
    {
        $this->increment = $increment;

        return $this;
    }

    private function normalize(mixed $value): string
    {
        return TimeValue::input($value);
    }

    protected function props(?FormContext $context = null): array
    {
        if (! in_array($this->hourFormat, ['12h', '24h'], true)) {
            throw new InvalidArgumentException('Invalid temporal hour format.');
        }
        if ($this->increment < 1) {
            throw new InvalidArgumentException('Time increment must be positive.');
        }

        return [...$this->temporalProps($this->normalize(...), true), 'hasSeconds' => $this->hasSeconds, 'hourFormat' => $this->hourFormat, 'increment' => $this->increment];
    }

    protected function structuralRules(?FormContext $context = null): array
    {
        return $this->temporalRules($this->normalize(...), 'H:i:s', $this->props($context));
    }

    public function prepareValue(mixed $value): ?string
    {
        return TimeValue::read($value);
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
            $record->setAttribute($this->name, $normalized);
        }
    }
}
