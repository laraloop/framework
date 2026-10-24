<?php

declare(strict_types=1);

namespace Laraloop\Tables\Filters;

use Illuminate\Database\Eloquent\Builder;

class DateRangeFilter extends Filter
{
    protected function supportedOperators(): array
    {
        return [Operator::BETWEEN, Operator::NOT_BETWEEN, Operator::IS_NULL, Operator::IS_NOT_NULL];
    }

    protected function defaultOperator(): string
    {
        return Operator::BETWEEN;
    }

    protected function valueDefinition(string $operator): array
    {
        return ['type' => in_array($operator, [Operator::BETWEEN, Operator::NOT_BETWEEN], true) ? 'date_range' : 'empty'];
    }

    public function validationRules(string $operator): array
    {
        return in_array($operator, [Operator::IS_NULL, Operator::IS_NOT_NULL], true) ? ['value' => ['prohibited']] : [
            'value' => ['required', 'array:start,end'],
            'value.start' => ['required', 'date_format:Y-m-d'],
            'value.end' => ['required', 'date_format:Y-m-d', 'after_or_equal:value.start'],
        ];
    }

    protected function applyValue(Builder $query, mixed $value, string $operator): void
    {
        $attribute = $query->getModel()->qualifyColumn($this->name);
        if ($operator === Operator::NOT_BETWEEN) {
            $query->whereDate($attribute, '<', $value['start'])->orWhereDate($attribute, '>', $value['end']);
        } else {
            $query->whereDate($attribute, '>=', $value['start'])->whereDate($attribute, '<=', $value['end']);
        }
    }
}
