<?php

declare(strict_types=1);

namespace Laraloop\Forms\Fields;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Laraloop\Forms\FormContext;

class Password extends Field
{
    private string $autocomplete = 'new-password';

    public function autocomplete(string $value): static
    {
        if (! in_array($value, ['current-password', 'new-password'], true)) {
            throw new InvalidArgumentException('Password autocomplete must be current-password or new-password.');
        }
        $this->autocomplete = $value;

        return $this;
    }

    public function type(): string
    {
        return 'password';
    }

    protected function structuralRules(?FormContext $context = null): array
    {
        return ['string'];
    }

    protected function props(?FormContext $context = null): array
    {
        return ['autocomplete' => $this->autocomplete];
    }

    public function resolve(Model $record): string
    {
        return '';
    }

    public function prepareValue(mixed $value): string
    {
        return '';
    }
}
