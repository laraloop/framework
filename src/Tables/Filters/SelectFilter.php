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
        return ['is', 'is_not', 'is_one_of', 'is_not_one_of', 'is_null', 'is_not_null'];
    }

    protected function defaultOperator(): string
    {
        return 'is';
    }

    protected function valueDefinition(string $operator): array
    {
        if (in_array($operator, ['is_null', 'is_not_null'], true)) {
            return ['type' => 'empty'];
        }
        $values = [];
        foreach ($this->options as $value => $label) {
            $values[] = ['value' => (string) $value, 'label' => $label];
        }

        return ['type' => in_array($operator, ['is_one_of', 'is_not_one_of'], true) ? 'enum_list' : 'enum', 'values' => $values];
    }

    public function validationRules(string $operator): array
    {
        if (in_array($operator, ['is_null', 'is_not_null'], true)) {
            return ['value' => ['prohibited']];
        }
        $choice = ['required', 'string', Rule::in(array_map('strval', array_keys($this->options)))];

        return in_array($operator, ['is_one_of', 'is_not_one_of'], true) ? ['value' => ['required', 'array', 'list', 'min:1'], 'value.*' => $choice] : ['value' => $choice];
    }

    protected function applyValue(Builder $query, mixed $value, string $operator): void
    {
        $attribute = $query->getModel()->qualifyColumn($this->name);
        match ($operator) {
            'is' => $query->where($attribute, '=', $value),
            'is_not' => $query->where($attribute, '!=', $value),
            'is_one_of' => $query->whereIn($attribute, $value),
            'is_not_one_of' => $query->whereNotIn($attribute, $value),
            default => throw new \InvalidArgumentException('Unsupported Select operator.'),
        };
    }
}
