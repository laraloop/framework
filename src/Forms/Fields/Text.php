<?php

declare(strict_types=1);

namespace Laraloop\Forms\Fields;

use Laraloop\Forms\FormContext;

class Text extends Field
{
    public function type(): string
    {
        return 'text';
    }

    protected function structuralRules(?FormContext $context = null): array
    {
        return ['string'];
    }

    public function prepareValue(mixed $value): string
    {
        return (string) $value;
    }
}
