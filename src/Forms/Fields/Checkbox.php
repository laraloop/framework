<?php

declare(strict_types=1);

namespace Laraloop\Forms\Fields;

class Checkbox extends Field
{
    public function type(): string
    {
        return 'checkbox';
    }

    protected function structuralRules(): array
    {
        return ['boolean'];
    }

    public function prepareValue(mixed $value): bool
    {
        return (bool) $value;
    }
}
