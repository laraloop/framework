<?php

declare(strict_types=1);

namespace Laraloop\Tables\Filters;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;
use Laraloop\Support\TimeValue;

class TimeFilter extends Filter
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
            ? ['type' => 'empty'] : ['type' => 'time'];
    }

    public function validationRules(string $operator): array
    {
        return in_array($operator, [Operator::IS_NULL, Operator::IS_NOT_NULL], true) ? ['value' => ['prohibited']] : [
            'value' => ['bail', 'required', 'string', function (string $attribute, mixed $value, Closure $fail): void {
                try {
                    $normalized = TimeValue::input($value);
                    if (substr($normalized, -2) !== '00') {
                        throw new InvalidArgumentException('Time filters operate at minute precision.');
                    }
                } catch (InvalidArgumentException) {
                    $fail(__('validation.date_format', ['attribute' => $this->getLabel(), 'format' => 'H:i']));
                }
            }],
        ];
    }

    protected function normalize(mixed $value, string $operator): mixed
    {
        return $value === null ? null : substr(TimeValue::input($value), 0, 5);
    }

    protected function applyValue(Builder $query, mixed $value, string $operator): void
    {
        $attribute = $query->getModel()->qualifyColumn($this->name);
        $start = $value.':00';
        $minutes = ((int) substr($value, 0, 2)) * 60 + (int) substr($value, 3, 2) + 1;
        $end = $minutes === 1440 ? null : sprintf('%02d:%02d:00', intdiv($minutes, 60), $minutes % 60);
        if ($operator === Operator::BEFORE) {
            $query->whereTime($attribute, '<', $start);
        } elseif ($operator === Operator::AFTER) {
            $end === null ? $query->whereRaw('0 = 1') : $query->whereTime($attribute, '>=', $end);
        } elseif ($operator === Operator::IS_NOT) {
            $query->whereTime($attribute, '<', $start);
            if ($end !== null) {
                $query->orWhereTime($attribute, '>=', $end);
            }
        } else {
            $query->whereTime($attribute, '>=', $start);
            if ($end !== null) {
                $query->whereTime($attribute, '<', $end);
            }
        }
    }
}
