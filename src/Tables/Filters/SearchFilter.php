<?php

declare(strict_types=1);

namespace Laraloop\Tables\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Expression;

/** @internal Created by Table::searchable(). */
final class SearchFilter extends Filter
{
    /** @var list<string> */
    private array $attributes = [];

    /** @param list<string> $attributes */
    public function attributes(array $attributes): self
    {
        $this->attributes = $attributes;

        return $this;
    }

    protected function supportedOperators(): array
    {
        return [Operator::CONTAINS];
    }

    protected function defaultOperator(): string
    {
        return Operator::CONTAINS;
    }

    protected function valueDefinition(string $operator): array
    {
        return ['type' => 'string'];
    }

    public function validationRules(string $operator): array
    {
        return ['value' => ['required', 'string']];
    }

    protected function applyValue(Builder $query, mixed $value, string $operator): void
    {
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value).'%';
        foreach ($this->attributes as $attribute) {
            $query->orWhere($query->getModel()->qualifyColumn($attribute), 'like', new Expression("? ESCAPE '!'"))->addBinding($pattern, 'where');
        }
    }
}
