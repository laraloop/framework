<?php

declare(strict_types=1);

namespace Laraloop\Actions;

final class ViewAction extends Action
{
    public static function make(string $name = 'view'): static
    {
        return new self($name);
    }

    protected function setUp(): void
    {
        $this->navigation = 'show';
        $this->target = 'record';
        $this->ability = 'view';
        $this->label = __('View');
    }
}
