<?php

declare(strict_types=1);

namespace Laraloop\Actions;

/** The declared HasMany foreign key must be nullable and its domain allow disassociation. */
final class DissociateAction extends Action
{
    public static function make(string $name = 'dissociate'): static
    {
        return new self($name);
    }

    protected function setUp(): void
    {
        $this->label(__('laraloop::messages.dissociate'))->authorize('update')->requiresConfirmation()
            ->dialogDescription(__('laraloop::messages.dissociate_confirmation'));
    }
}
