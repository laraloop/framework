<?php

declare(strict_types=1);

namespace Laraloop\Actions;

class ForceDeleteAction extends Action
{
    public static function make(string $name = 'force-delete'): static
    {
        return new static($name);
    }

    protected function setUp(): void
    {
        $this->modelOperation = 'forceDelete';
        $this->authorize('forceDelete')->label(__('laraloop::messages.delete_permanently'))->icon('laraloop:force-delete')->destructive()
            ->dialogDescription(__('laraloop::messages.force_delete_confirmation'));
    }
}
