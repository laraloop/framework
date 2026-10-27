<?php

declare(strict_types=1);

namespace Laraloop\Forms\Fields;

use Laraloop\Forms\FormContext;

class Checkbox extends Field
{
    public function type(): string
    {
        return 'checkbox';
    }

    protected function structuralRules(?FormContext $context = null): array
    {
        return ['boolean'];
    }

    public function prepareValue(mixed $value): bool
    {
        return (bool) $value;
    }
}
