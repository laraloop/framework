<?php

declare(strict_types=1);

namespace Laraloop\Tables\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Expression;
use InvalidArgumentException;

class TextFilter extends Filter
{
    protected function supportedOperators(): array
    {
        return [Operator::CONTAINS, Operator::NOT_CONTAINS, Operator::IS, Operator::IS_NOT, Operator::STARTS_WITH, Operator::ENDS_WITH, Operator::IS_NULL, Operator::IS_NOT_NULL];
    }

    protected function defaultOperator(): string
    {
        return Operator::CONTAINS;
    }

    protected function valueDefinition(string $operator): array
    {
        return ['type' => in_array($operator, [Operator::IS_NULL, Operator::IS_NOT_NULL], true) ? 'empty' : 'string'];
    }

    public function validationRules(string $operator): array
    {
        return in_array($operator, [Operator::IS_NULL, Operator::IS_NOT_NULL], true) ? [] : ['value' => ['required', 'string']];
    }

    protected function applyValue(Builder $query, mixed $value, string $operator): void
    {
        $column = $query->getModel()->qualifyColumn($this->name);
        if (in_array($operator, [Operator::IS, Operator::IS_NOT], true)) {
            $query->where($column, $operator === Operator::IS ? '=' : '!=', $value);

            return;
        }
        $literal = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
        $pattern = match ($operator) {
            Operator::STARTS_WITH => $literal.'%',
            Operator::ENDS_WITH => '%'.$literal,
            Operator::CONTAINS, Operator::NOT_CONTAINS => '%'.$literal.'%',
            default => throw new InvalidArgumentException('Unsupported text filter operator: '.$operator),
        };
        $query->where($column, $operator === Operator::NOT_CONTAINS ? 'not like' : 'like', new Expression("? ESCAPE '!'"))->addBinding($pattern, 'where');
    }
}
