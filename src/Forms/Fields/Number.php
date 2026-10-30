<?php

declare(strict_types=1);

namespace Laraloop\Forms\Fields;

use Closure;
use InvalidArgumentException;
use Laraloop\Forms\FormContext;
use Laraloop\Support\NumberValue;

class Number extends Field
{
    private const MAX_SAFE = 9007199254740991;

    private bool $integer = false;

    private int|float|null $min = null;

    private int|float|null $max = null;

    private int|float $step = 1;

    public function type(): string
    {
        return 'number';
    }

    public function integer(bool $integer = true): static
    {
        $this->integer = $integer;

        return $this;
    }

    public function min(int|float|null $min): static
    {
        $this->min = $min;

        return $this;
    }

    public function max(int|float|null $max): static
    {
        $this->max = $max;

        return $this;
    }

    public function step(int|float $step): static
    {
        if (! is_finite((float) $step) || $step <= 0) {
            $this->invalid('step must be positive and finite');
        }
        $this->step = $step;

        return $this;
    }

    private function invalid(string $reason): never
    {
        throw new InvalidArgumentException("Number [{$this->name}]: {$reason}.");
    }

    private function checkConfiguration(): void
    {
        foreach (['min' => $this->min, 'max' => $this->max] as $name => $value) {
            if ($value !== null && ! is_finite((float) $value)) {
                $this->invalid("{$name} must be finite");
            }
        }
        if ($this->min !== null && $this->max !== null && ($this->min > $this->max || ($this->integer && ceil($this->min) > floor($this->max)))) {
            $this->invalid('min/max must define a nonempty interval compatible with integer');
        }
    }

    public function prepareValue(mixed $value): int|float|null
    {
        $number = NumberValue::prepare($value);
        if ($number !== null && abs($number) > self::MAX_SAFE) {
            $this->invalid('value is outside the safe JavaScript domain');
        }

        return $number;
    }

    protected function structuralRules(?FormContext $context = null): array
    {
        $this->checkConfiguration();

        return [
            'numeric',
            function (string $attribute, mixed $value, Closure $fail): void {
                try {
                    $number = $this->prepareValue($value);
                } catch (InvalidArgumentException) {
                    $fail(__('validation.numeric', ['attribute' => $this->getLabel()]));

                    return;
                }
                if ($number === null) {
                    return;
                }

                // Laravel's integer/size rules stringify floats using PHP precision.
                // Compare floats directly; retain Laravel's integer syntax for strings.
                if ($this->integer && (is_float($value) ? floor($value) !== $value : filter_var($value, FILTER_VALIDATE_INT) === false)) {
                    $fail(__('validation.integer', ['attribute' => $this->getLabel()]));
                }
                if ($this->min !== null && $number < $this->min) {
                    $fail(__('validation.min.numeric', [
                        'attribute' => $this->getLabel(),
                        'min' => json_encode($this->min, JSON_THROW_ON_ERROR),
                    ]));
                }
                if ($this->max !== null && $number > $this->max) {
                    $fail(__('validation.max.numeric', [
                        'attribute' => $this->getLabel(),
                        'max' => json_encode($this->max, JSON_THROW_ON_ERROR),
                    ]));
                }
            },
        ];
    }

    protected function props(?FormContext $context = null): array
    {
        $this->checkConfiguration();

        return ['isIntegerOnly' => $this->integer, 'min' => $this->min, 'max' => $this->max, 'step' => $this->step];
    }
}
