<?php

declare(strict_types=1);

namespace Laraloop\Actions;

class RestoreAction extends Action
{
    public static function make(string $name = 'restore'): static
    {
        return new static($name);
    }

    protected function setUp(): void
    {
        $this->modelOperation = 'restore';
        $this->authorize('restore')->label(__('laraloop::messages.restore'))->icon('laraloop:restore')->requiresConfirmation()
            ->dialogDescription(__('laraloop::messages.restore_confirmation'));
    }
}
