<?php

declare(strict_types=1);

namespace Laraloop\Forms\Fields\Concerns;

use Closure;
use InvalidArgumentException;

/** Local limits and native presentation, shared by the three temporal Fields. */
trait HasTemporalLimits
{
    private string $presentation = 'adaptive-native';

    private ?string $min = null;

    private ?string $max = null;

    public function presentation(string $presentation): static
    {
        $this->presentation = $presentation;

        return $this;
    }

    public function min(?string $min): static
    {
        $this->min = $min;

        return $this;
    }

    public function max(?string $max): static
    {
        $this->max = $max;

        return $this;
    }

    /** @param Closure(mixed): string $normalize
     * @return array{presentation: string, min: ?string, max: ?string} */
    private function temporalProps(Closure $normalize, bool $textInput = false): array
    {
        $presentations = ['popover', 'bottom-sheet', 'native', 'adaptive-bottom-sheet', 'adaptive-native'];
        if ($textInput) {
            $presentations[] = 'text-input';
        }
        if (! in_array($this->presentation, $presentations, true)) {
            throw new InvalidArgumentException('Invalid temporal presentation for '.$this->name.'.');
        }
        $min = $this->min === null ? null : $normalize($this->min);
        $max = $this->max === null ? null : $normalize($this->max);
        if ($min !== null && $max !== null && $min > $max) {
            throw new InvalidArgumentException('Temporal minimum exceeds maximum for '.$this->name.'.');
        }

        return ['presentation' => $this->presentation, 'min' => $min, 'max' => $max];
    }

    /** @param Closure(mixed): string $normalize
     * @param array<string, mixed> $props
     * @return list<mixed> */
    private function temporalRules(Closure $normalize, string $format, array $props): array
    {
        return ['bail', 'string', function (string $attribute, mixed $value, Closure $fail) use ($normalize, $format, $props): void {
            try {
                $normalized = $normalize($value);
            } catch (InvalidArgumentException) {
                $fail(__('validation.date_format', ['attribute' => $this->getLabel(), 'format' => $format]));

                return;
            }
            if ($props['min'] !== null && $normalized < $props['min']) {
                $fail(__('validation.after_or_equal', ['attribute' => $this->getLabel(), 'date' => $props['min']]));
            }
            if ($props['max'] !== null && $normalized > $props['max']) {
                $fail(__('validation.before_or_equal', ['attribute' => $this->getLabel(), 'date' => $props['max']]));
            }
        }];
    }
}
