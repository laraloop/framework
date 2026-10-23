<?php

declare(strict_types=1);

namespace Laraloop\Actions\Data;

final readonly class ActionData
{
    /** @param array<string, mixed> $presentation
     * @param array<string, mixed> $behavior */
    public function __construct(public array $presentation, public array $behavior, public bool $disabled, public ?string $denial, public ?string $recordKey = null) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [...$this->presentation, 'disabled' => $this->disabled, 'denial' => $this->denial, 'behavior' => $this->behavior, ...($this->recordKey === null ? [] : ['recordKey' => $this->recordKey])];
    }
}
