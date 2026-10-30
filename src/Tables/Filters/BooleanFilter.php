<?php

declare(strict_types=1);

namespace Laraloop\Tables\Filters;

use Illuminate\Database\Eloquent\Builder;

class BooleanFilter extends Filter
{
    protected function supportedOperators(): array
    {
        return [Operator::IS, Operator::IS_NULL, Operator::IS_NOT_NULL];
    }

    protected function defaultOperator(): string
    {
        return Operator::IS;
    }

    protected function valueDefinition(string $operator): array
    {
        return $operator === Operator::IS ? ['type' => 'enum', 'values' => [['value' => '1', 'label' => __('laraloop::messages.yes')], ['value' => '0', 'label' => __('laraloop::messages.no')]]] : ['type' => 'empty'];
    }

    public function validationRules(string $operator): array
    {
        return ['value' => $operator === Operator::IS ? ['required', 'boolean'] : ['prohibited']];
    }

    protected function normalize(mixed $value, string $operator): mixed
    {
        return $operator === Operator::IS ? (bool) $value : null;
    }

    protected function applyValue(Builder $query, mixed $value, string $operator): void
    {
        $query->where($query->getModel()->qualifyColumn($this->name), $value);
    }
}
