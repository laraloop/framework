<?php

declare(strict_types=1);

namespace Laraloop\Forms\Fields;

use Laraloop\Forms\FormContext;
use Laraloop\Support\DateValue;

class Date extends Field
{
    public function type(): string
    {
        return 'date';
    }

    protected function structuralRules(?FormContext $context = null): array
    {
        return ['date_format:Y-m-d'];
    }

    public function prepareValue(mixed $value): ?string
    {
        return DateValue::iso($value);
    }
}
