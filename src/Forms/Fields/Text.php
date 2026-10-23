<?php

declare(strict_types=1);

namespace Laraloop\Forms\Fields;

class Text extends Field
{
    public function type(): string
    {
        return 'text';
    }

    protected function structuralRules(): array
    {
        return ['string'];
    }

    public function prepareValue(mixed $value): string
    {
        return (string) $value;
    }
}
