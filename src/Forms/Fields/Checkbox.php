<?php

declare(strict_types=1);

namespace Laraloop\Forms\Fields;

use Illuminate\Database\Eloquent\Model;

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

    public function resolve(Model $record): bool
    {
        return (bool) parent::resolve($record);
    }
}
