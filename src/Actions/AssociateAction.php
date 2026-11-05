<?php

declare(strict_types=1);

namespace Laraloop\Actions;

final class AssociateAction extends RecordPickerAction
{
    public static function make(string $name = 'associate'): static
    {
        return new self($name);
    }

    protected function setUp(): void
    {
        $this->label(__('laraloop::messages.associate'))
            ->dialogDescription(__('laraloop::messages.associate_description'));
    }
}
