<?php

declare(strict_types=1);

namespace Laraloop\Tables\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

class SelectFilter extends Filter
{
    /** @var array<string|int, string> */
    protected array $options = [];

    /** @param array<string|int, string> $options */
    public function options(array $options): static
    {
        $this->options = $options;

        return $this;
    }

    protected function supportedOperators(): array
    {
        return [Operator::IS, Operator::IS_NOT, Operator::IS_ONE_OF, Operator::IS_NOT_ONE_OF, Operator::IS_NULL, Operator::IS_NOT_NULL];
    }

    protected function defaultOperator(): string
    {
        return Operator::IS;
    }

    protected function valueDefinition(string $operator): array
    {
        if (in_array($operator, [Operator::IS_NULL, Operator::IS_NOT_NULL], true)) {
            return ['type' => 'empty'];
        }
        $values = [];
        foreach ($this->options as $value => $label) {
            $values[] = ['value' => (string) $value, 'label' => $label];
        }

        return ['type' => in_array($operator, [Operator::IS_ONE_OF, Operator::IS_NOT_ONE_OF], true) ? 'enum_list' : 'enum', 'values' => $values];
    }

    public function validationRules(string $operator): array
    {
        if (in_array($operator, [Operator::IS_NULL, Operator::IS_NOT_NULL], true)) {
            return ['value' => ['prohibited']];
        }
        $choice = ['required', 'string', Rule::in(array_map('strval', array_keys($this->options)))];

        return in_array($operator, [Operator::IS_ONE_OF, Operator::IS_NOT_ONE_OF], true) ? ['value' => ['required', 'array', 'list', 'min:1'], 'value.*' => $choice] : ['value' => $choice];
    }

    protected function applyValue(Builder $query, mixed $value, string $operator): void
    {
        $attribute = $query->getModel()->qualifyColumn($this->name);
        match ($operator) {
            Operator::IS => $query->where($attribute, '=', $value),
            Operator::IS_NOT => $query->where($attribute, '!=', $value),
            Operator::IS_ONE_OF => $query->whereIn($attribute, $value),
            Operator::IS_NOT_ONE_OF => $query->whereNotIn($attribute, $value),
            default => throw new \InvalidArgumentException('Unsupported Select operator.'),
        };
    }
}
