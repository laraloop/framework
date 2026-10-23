<?php

declare(strict_types=1);

namespace Laraloop\Tables\Filters;

use Illuminate\Database\Eloquent\Builder;

class DateRangeFilter extends Filter
{
    protected function supportedOperators(): array
    {
        return ['between', 'not_between', 'is_null', 'is_not_null'];
    }

    protected function defaultOperator(): string
    {
        return 'between';
    }

    protected function valueDefinition(string $operator): array
    {
        return ['type' => in_array($operator, ['between', 'not_between'], true) ? 'date_range' : 'empty'];
    }

    public function validationRules(string $operator): array
    {
        return in_array($operator, ['is_null', 'is_not_null'], true) ? ['value' => ['prohibited']] : [
            'value' => ['required', 'array:start,end'],
            'value.start' => ['required', 'date_format:Y-m-d'],
            'value.end' => ['required', 'date_format:Y-m-d', 'after_or_equal:value.start'],
        ];
    }

    protected function applyValue(Builder $query, mixed $value, string $operator): void
    {
        $attribute = $query->getModel()->qualifyColumn($this->name);
        if ($operator === 'not_between') {
            $query->whereDate($attribute, '<', $value['start'])->orWhereDate($attribute, '>', $value['end']);
        } else {
            $query->whereDate($attribute, '>=', $value['start'])->whereDate($attribute, '<=', $value['end']);
        }
    }
}
