<?php

declare(strict_types=1);

namespace Laraloop\Tables\Filters;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;
use Laraloop\Support\Concerns\HasTimezone;
use Laraloop\Support\DateTimeValue;

class DateTimeFilter extends Filter
{
    use HasTimezone;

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
        $this->resolvedTimezone();

        return in_array($operator, [Operator::IS_NULL, Operator::IS_NOT_NULL], true)
            ? ['type' => 'empty'] : ['type' => 'custom', 'renderer' => 'date-time', 'props' => ['label' => $this->getLabel(), 'timezone' => $this->resolvedTimezone()]];
    }

    public function validationRules(string $operator): array
    {
        $this->resolvedTimezone();

        return in_array($operator, [Operator::IS_NULL, Operator::IS_NOT_NULL], true) ? ['value' => ['prohibited']] : [
            'value' => ['bail', 'required', 'string', function (string $attribute, mixed $value, Closure $fail): void {
                try {
                    DateTimeValue::local($value, $this->resolvedTimezone());
                } catch (InvalidArgumentException) {
                    $fail(__('validation.date_format', ['attribute' => $this->getLabel(), 'format' => 'Y-m-d\TH:i:s']));
                }
            }],
        ];
    }

    protected function normalize(mixed $value, string $operator): mixed
    {
        return $value === null ? null : DateTimeValue::local($value, $this->resolvedTimezone())->setTimezone(DateTimeValue::timezone());
    }

    protected function applyValue(Builder $query, mixed $value, string $operator): void
    {
        $attribute = $query->getModel()->qualifyColumn($this->name);
        $start = $value->format('Y-m-d H:i:s');
        // Add an elapsed second in UTC, including across repeated local hours.
        $next = $value->utc()->addSecond()->setTimezone(DateTimeValue::timezone());
        $end = $next->year > 9999 ? null : $next->format('Y-m-d H:i:s');
        if ($operator === Operator::BEFORE) {
            $query->where($attribute, '<', $start);
        } elseif ($operator === Operator::AFTER) {
            $end === null ? $query->whereRaw('0 = 1') : $query->where($attribute, '>=', $end);
        } elseif ($operator === Operator::IS_NOT) {
            $query->where($attribute, '<', $start);
            if ($end !== null) {
                $query->orWhere($attribute, '>=', $end);
            }
        } else {
            $query->where($attribute, '>=', $start);
            if ($end !== null) {
                $query->where($attribute, '<', $end);
            }
        }
    }
}
