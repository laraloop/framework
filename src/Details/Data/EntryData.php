<?php

declare(strict_types=1);

namespace Laraloop\Details\Data;

final class EntryData
{
    /** @param array<string, mixed> $props
     * @param array<string, mixed>|null $content */
    public function __construct(public string $key, public string $type, public string $label, public array $props, public ?array $content) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return ['key' => $this->key, 'type' => $this->type, 'label' => $this->label, 'props' => (object) $this->props, 'content' => $this->content === null ? null : (object) $this->content];
    }
}
