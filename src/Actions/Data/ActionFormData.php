<?php

declare(strict_types=1);

namespace Laraloop\Actions\Data;

use Laraloop\Forms\Data\FormData;

final readonly class ActionFormData
{
    /** @param array{title:string, description:string, confirmLabel:string, cancelLabel:string}|null $dialog */
    public function __construct(public string $key, public ?FormData $form, public ?array $dialog, public int $excludedCount) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return ['key' => $this->key, 'form' => $this->form?->toArray(), 'dialog' => $this->dialog, 'excludedCount' => $this->excludedCount];
    }
}
