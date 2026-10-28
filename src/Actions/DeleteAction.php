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
        $this->authorize('delete')->label(__('Delete'))->icon('laraloop:delete')->destructive()
            ->dialogDescription(__('Delete the selected records? Records without soft deletion cannot be restored.'));
    }
}
