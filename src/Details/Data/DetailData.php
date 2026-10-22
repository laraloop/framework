<?php

declare(strict_types=1);

namespace Laraloop\Details\Data;

final class DetailData
{
    /** @param list<EntryData> $entries */
    public function __construct(public array $entries) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return ['entries' => array_map(fn (EntryData $entry) => $entry->toArray(), $this->entries)];
    }
}
