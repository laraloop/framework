<?php

declare(strict_types=1);

namespace Laraloop\Actions;

use Illuminate\Database\Eloquent\Model;

final class DetachAction extends Action
{
    public static function make(string $name = 'detach'): static
    {
        return new self($name);
    }

    /** @internal Eligibility follows the configured relation, not the target's deletion state. */
    public function appliesTo(Model $record): bool
    {
        return true;
    }

    protected function setUp(): void
    {
        $this->label(__('laraloop::messages.detach'))->requiresConfirmation()
            ->dialogDescription(__('laraloop::messages.detach_confirmation'));
    }
}
