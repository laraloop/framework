<?php

declare(strict_types=1);

namespace Laraloop\Actions;

final class AttachAction extends RecordPickerAction
{
    public static function make(string $name = 'attach'): static
    {
        return new self($name);
    }

    protected function setUp(): void
    {
        $this->label(__('laraloop::messages.attach'));
    }
}
