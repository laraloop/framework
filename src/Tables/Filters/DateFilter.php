<?php

declare(strict_types=1);

namespace Laraloop\Tables\Filters;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;
use Laraloop\Support\DateTimeValue;

class DateFilter extends Filter
{
    protected function supportedOperators(): array
    {
        return [Operator::IS, Operator::IS_NOT, Operator::BEFORE, Operator::AFTER, Operator::IS_NULL, Operator::IS_NOT_NULL];
    }

    protected function defaultOperator(): string
    {
        return Operator::IS;
    }

    protected function valueDefinition(string $operator): array
    {
        return in_array($operator, [Operator::IS_NULL, Operator::IS_NOT_NULL], true)
            ? ['type' => 'empty'] : ['type' => 'custom', 'renderer' => 'date', 'props' => ['label' => $this->getLabel()]];
    }

    public function validationRules(string $operator): array
    {
        return in_array($operator, [Operator::IS_NULL, Operator::IS_NOT_NULL], true) ? ['value' => ['prohibited']] : [
            'value' => ['bail', 'required', 'string', function (string $attribute, mixed $value, Closure $fail): void {
                try {
                    DateTimeValue::date($value);
                } catch (InvalidArgumentException) {
                    $fail(__('validation.date_format', ['attribute' => $this->getLabel(), 'format' => 'Y-m-d']));
                }
            }],
        ];
    }

    protected function normalize(mixed $value, string $operator): mixed
    {
        return $value === null ? null : DateTimeValue::date($value);
    }

    protected function applyValue(Builder $query, mixed $value, string $operator): void
    {
        $attribute = $query->getModel()->qualifyColumn($this->name);
        $query->whereDate($attribute, match ($operator) {
            Operator::IS_NOT => '!=',
            Operator::BEFORE => '<',
            Operator::AFTER => '>',
            default => '=',
        }, $value);
    }
}
