<?php

declare(strict_types=1);

namespace Laraloop\Actions;

final class CreateAction extends Action
{
    public static function make(string $name = 'create'): static
    {
        return new self($name);
    }

    protected function setUp(): void
    {
        $this->primary = true;
        $this->navigation = 'create';
        $this->target = 'standalone';
        $this->ability = 'create';
        $this->label = __('Create');
    }
}
