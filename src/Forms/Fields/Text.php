<?php

declare(strict_types=1);

namespace Laraloop\Forms\Fields;

use Illuminate\Database\Eloquent\Model;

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

    public function resolve(Model $record): string
    {
        return (string) parent::resolve($record);
    }
}
