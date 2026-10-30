<?php

declare(strict_types=1);

namespace Laraloop\Actions;

class DeleteAction extends Action
{
    public static function make(string $name = 'delete'): static
    {
        return new static($name);
    }

    protected function setUp(): void
    {
        $this->modelOperation = 'delete';
        $this->authorize('delete')->label(__('laraloop::messages.delete'))->icon('laraloop:delete')->destructive()
            ->dialogDescription(__('laraloop::messages.delete_confirmation'));
    }
}
