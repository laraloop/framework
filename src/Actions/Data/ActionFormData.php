<?php

declare(strict_types=1);

namespace Laraloop\Actions\Data;

use Laraloop\Forms\Data\FormData;

final readonly class ActionFormData
{
    public function __construct(public string $key, public FormData $form, public int $excludedCount) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return ['key' => $this->key, 'form' => $this->form->toArray(), 'excludedCount' => $this->excludedCount];
    }
}
