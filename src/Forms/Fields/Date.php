<?php

declare(strict_types=1);

namespace Laraloop\Forms\Fields;

use Illuminate\Database\Eloquent\Model;
use Laraloop\Support\DateValue;

class Date extends Field
{
    public function type(): string
    {
        return 'date';
    }

    protected function structuralRules(): array
    {
        return ['date_format:Y-m-d'];
    }

    public function resolve(Model $record): ?string
    {
        return DateValue::iso(parent::resolve($record));
    }
}
