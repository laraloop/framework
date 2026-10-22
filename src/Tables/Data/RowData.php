<?php

declare(strict_types=1);

namespace Laraloop\Tables\Data;

final class RowData
{
    /** @param array<string, array<string, mixed>> $cells
     * @param array<string, string> $links */
    public function __construct(public string $key, public array $cells, public array $links = []) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return ['key' => $this->key, 'cells' => $this->cells, 'links' => (object) $this->links];
    }
}
