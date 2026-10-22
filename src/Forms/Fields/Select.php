<?php

declare(strict_types=1);

namespace Laraloop\Forms\Fields;

use Illuminate\Validation\Rule;

class Select extends Field
{
    /** @var array<string, string> */
    private array $options = [];

    /** @param array<string, string> $options */
    public function options(array $options): static
    {
        $this->options = $options;

        return $this;
    }

    public function type(): string
    {
        return 'select';
    }

    protected function structuralRules(): array
    {
        return ['string', Rule::in(array_keys($this->options))];
    }

    protected function props(): array
    {
        $options = [];
        foreach ($this->options as $value => $label) {
            $options[] = ['value' => (string) $value, 'label' => $label];
        }

        return ['options' => $options];
    }
}
