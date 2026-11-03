<?php

declare(strict_types=1);

namespace Laraloop\Tables\Filters;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

class NumberFilter extends Filter
{
    private bool $integer = false;

    private int|float|null $min = null;

    private int|float|null $max = null;

    private ?string $units = null;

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

    public function units(?string $units): static
    {
        $this->units = $units;

        return $this;
    }

    private function checkConfiguration(): void
    {
        foreach ([$this->min, $this->max] as $value) {
            if ($value !== null && ! is_finite((float) $value)) {
                throw new InvalidArgumentException("NumberFilter [{$this->name}]: min/max must be finite.");
            }
        }
        if ($this->min !== null && $this->max !== null && ($this->min > $this->max || ($this->integer && ceil($this->min) > floor($this->max)))) {
            throw new InvalidArgumentException("NumberFilter [{$this->name}]: min/max must define a nonempty interval compatible with integer.");
        }
    }

    protected function supportedOperators(): array
    {
        return [Operator::IS, Operator::IS_NOT, Operator::GREATER_THAN, Operator::GREATER_THAN_OR_EQUAL, Operator::LESS_THAN, Operator::LESS_THAN_OR_EQUAL, Operator::IS_NULL, Operator::IS_NOT_NULL];
    }

    protected function defaultOperator(): string
    {
        return Operator::IS;
    }

    protected function valueDefinition(string $operator): array
    {
        $this->checkConfiguration();
        if (in_array($operator, [Operator::IS_NULL, Operator::IS_NOT_NULL], true)) {
            return ['type' => 'empty'];
        }

        return array_filter(['type' => $this->integer ? 'integer' : 'float', 'minValue' => $this->min, 'maxValue' => $this->max, 'units' => $this->units], fn ($value) => $value !== null);
    }

    public function validationRules(string $operator): array
    {
        $this->checkConfiguration();
        if (in_array($operator, [Operator::IS_NULL, Operator::IS_NOT_NULL], true)) {
            return [];
        }

        return ['value' => ['required', function (string $attribute, mixed $value, Closure $fail): void {
            // The codec has already checked the native numeric shape. Avoid stringifying
            // floats: PHP precision can erase a fraction or change an inclusive bound.
            if (abs($value) > 9007199254740991) {
                $fail(__('validation.numeric', ['attribute' => $this->getLabel()]));
            }
            if ($this->integer && is_float($value) && floor($value) !== $value) {
                $fail(__('validation.integer', ['attribute' => $this->getLabel()]));
            }
            if ($this->min !== null && $value < $this->min) {
                $fail(__('validation.min.numeric', ['attribute' => $this->getLabel(), 'min' => json_encode($this->min, JSON_THROW_ON_ERROR)]));
            }
            if ($this->max !== null && $value > $this->max) {
                $fail(__('validation.max.numeric', ['attribute' => $this->getLabel(), 'max' => json_encode($this->max, JSON_THROW_ON_ERROR)]));
            }
        }]];
    }

    protected function applyValue(Builder $query, mixed $value, string $operator): void
    {
        $comparison = match ($operator) {
            Operator::IS => '=',
            Operator::IS_NOT => '!=',
            Operator::GREATER_THAN => '>',
            Operator::GREATER_THAN_OR_EQUAL => '>=',
            Operator::LESS_THAN => '<',
            Operator::LESS_THAN_OR_EQUAL => '<=',
            default => throw new InvalidArgumentException('Unsupported number filter operator: '.$operator),
        };
        $query->where($query->getModel()->qualifyColumn($this->name), $comparison, $value);
    }
}
