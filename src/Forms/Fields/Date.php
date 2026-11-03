<?php

declare(strict_types=1);

namespace Laraloop\Forms\Fields;

use Laraloop\Forms\Fields\Concerns\HasTemporalLimits;
use Laraloop\Forms\FormContext;
use Laraloop\Support\DateTimeValue;
use Laraloop\Support\DateValue;

class Date extends Field
{
    use HasTemporalLimits;

    public function type(): string
    {
        return 'date';
    }

    protected function structuralRules(?FormContext $context = null): array
    {
        return $this->temporalRules(DateTimeValue::date(...), 'Y-m-d', $this->props($context));
    }

    protected function props(?FormContext $context = null): array
    {
        return $this->temporalProps(DateTimeValue::date(...));
    }

    public function prepareValue(mixed $value): ?string
    {
        return DateValue::iso($value);
    }
}
