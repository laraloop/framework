<?php

declare(strict_types=1);

namespace Laraloop\Forms\Fields;

use Closure;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Laraloop\Forms\FormContext;

class MultiSelect extends Field
{
    /** @var array<int|string, string> */
    private array $options = [];

    /** @param array<int|string, string> $options */
    public function options(array $options): static
    {
        $this->options = $options;

        return $this;
    }

    public function type(): string
    {
        return 'multi-select';
    }

    /** @return list<string> */
    public function prepareValue(mixed $value): array
    {
        if ($value === null) {
            return [];
        }
        if (! is_array($value) || ! array_is_list($value)) {
            throw new InvalidArgumentException("Field [{$this->name}] requires a list of distinct option strings.");
        }
        $seen = [];
        foreach ($value as $item) {
            if (! is_string($item) || in_array($item, $seen, true) || ! array_key_exists($item, $this->options)) {
                throw new InvalidArgumentException("Field [{$this->name}] requires a list of distinct option strings.");
            }
            $seen[] = $item;
        }

        return $value;
    }

    protected function structuralRules(?FormContext $context = null): array
    {
        return ['bail', 'array', 'list', function (string $attribute, mixed $value, Closure $fail): void {
            // Structural guards also keep malformed requests out of array operations.
            if (! is_array($value) || ! array_is_list($value)) {
                return;
            }
            $seen = [];
            foreach ($value as $item) {
                if (! is_string($item)) {
                    $fail('validation.string')->translate();

                    return;
                }
                if (in_array($item, $seen, true)) {
                    $fail('validation.distinct')->translate();

                    return;
                }
                $seen[] = $item;
            }
        }, Rule::in(array_keys($this->options))];
    }

    protected function props(?FormContext $context = null): array
    {
        $options = [];
        foreach ($this->options as $value => $label) {
            $options[] = ['value' => (string) $value, 'label' => $label];
        }

        return ['options' => $options];
    }
}
