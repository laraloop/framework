<?php

declare(strict_types=1);

namespace Laraloop\Forms\Fields;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use InvalidArgumentException;
use Laraloop\Forms\FormContext;

class Tokenizer extends Field
{
    /** @var array<int|string, string> */
    private array $options = [];

    private bool $hasCreate = false;

    /** @param array<int|string, string> $options */
    public function options(array $options): static
    {
        $this->options = $options;

        return $this;
    }

    public function hasCreate(bool $enabled = true): static
    {
        $this->hasCreate = $enabled;

        return $this;
    }

    public function type(): string
    {
        return 'tokenizer';
    }

    /** @return list<string> */
    public function prepareValue(mixed $value): array
    {
        if ($value === null) {
            return [];
        }
        if (! is_array($value) || ! array_is_list($value) || $this->invalidToken($value) !== null) {
            throw new InvalidArgumentException("Field [{$this->name}] requires distinct nonempty strings allowed by its options or hasCreate().");
        }

        return $value;
    }

    /** @param list<mixed> $value */
    private function invalidToken(array $value): ?string
    {
        $seen = [];
        foreach ($value as $item) {
            if (! is_string($item)) {
                return 'validation.string';
            }
            if (trim($item) === '' || preg_match('/^\s*$/u', $item) === 1) {
                return 'validation.required';
            }
            if (in_array($item, $seen, true)) {
                return 'validation.distinct';
            }
            if (! $this->hasCreate && ! array_key_exists($item, $this->options)) {
                return 'validation.in';
            }
            $seen[] = $item;
        }

        return null;
    }

    protected function structuralRules(?FormContext $context = null): array
    {
        return ['bail', new class implements ValidationRule
        {
            // Laravel skips non-implicit rules for empty strings, but these are not lists.
            public bool $implicit = true;

            public function validate(string $attribute, mixed $value, Closure $fail): void
            {
                if (is_string($value)) {
                    $fail('validation.array')->translate();
                }
            }
        }, 'array', 'list', function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_array($value) || ! array_is_list($value)) {
                return;
            }
            $error = $this->invalidToken($value);
            if ($error !== null) {
                $fail($error)->translate();
            }
        }];
    }

    protected function props(?FormContext $context = null): array
    {
        $options = [];
        foreach ($this->options as $value => $label) {
            $options[] = ['value' => (string) $value, 'label' => $label];
        }

        return ['options' => $options, 'hasCreate' => $this->hasCreate];
    }
}
