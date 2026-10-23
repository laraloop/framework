<?php

declare(strict_types=1);

namespace Laraloop\Actions;

final class EditAction extends Action
{
    public static function make(string $name = 'edit'): static
    {
        return new self($name);
    }

    protected function setUp(): void
    {
        $this->navigation = 'edit';
        $this->target = 'record';
        $this->ability = 'update';
        $this->label = __('Edit');
    }
}
