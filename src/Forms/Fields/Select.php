<?php

declare(strict_types=1);

namespace Laraloop\Forms\Fields;

use Illuminate\Validation\Rule;
use Laraloop\Forms\FormContext;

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

    protected function structuralRules(?FormContext $context = null): array
    {
        return ['string', Rule::in(array_keys($this->options))];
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
