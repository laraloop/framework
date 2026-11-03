<?php

declare(strict_types=1);

namespace Laraloop\Tables\Data;

final class ColumnData
{
    /** @param array<string, mixed> $props */
    public function __construct(public string $key, public string $type, public string $label, public array $props = [], public bool $sortable = false, public ?int $width = null, public ?int $minWidth = null) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return ['key' => $this->key, 'type' => $this->type, 'label' => $this->label, 'props' => (object) $this->props, 'sortable' => $this->sortable, ...($this->width === null ? [] : ['width' => $this->width]), ...($this->minWidth === null ? [] : ['minWidth' => $this->minWidth])];
    }
}
