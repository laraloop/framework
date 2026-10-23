<?php

declare(strict_types=1);

namespace Laraloop\Tables\Filters;

use Illuminate\Database\Eloquent\Builder;

class BooleanFilter extends Filter
{
    protected function supportedOperators(): array
    {
        return ['is', 'is_null', 'is_not_null'];
    }

    protected function defaultOperator(): string
    {
        return 'is';
    }

    protected function valueDefinition(string $operator): array
    {
        return $operator === 'is' ? ['type' => 'enum', 'values' => [['value' => '1', 'label' => __('Yes')], ['value' => '0', 'label' => __('No')]]] : ['type' => 'empty'];
    }

    public function validationRules(string $operator): array
    {
        return ['value' => $operator === 'is' ? ['required', 'boolean'] : ['prohibited']];
    }

    protected function normalize(mixed $value, string $operator): mixed
    {
        return $operator === 'is' ? (bool) $value : null;
    }

    protected function applyValue(Builder $query, mixed $value, string $operator): void
    {
        $query->where($query->getModel()->qualifyColumn($this->name), $value);
    }
}
