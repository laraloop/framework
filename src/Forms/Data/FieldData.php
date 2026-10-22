<?php

declare(strict_types=1);

namespace Laraloop\Forms\Data;

final class FieldData
{
    /** @param array<string, mixed> $props */
    public function __construct(public string $name, public string $type, public string $label, public array $props = []) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return ['name' => $this->name, 'type' => $this->type, 'label' => $this->label, 'props' => (object) $this->props];
    }
}
