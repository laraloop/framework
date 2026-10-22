<?php

declare(strict_types=1);

namespace Laraloop\Details;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Laraloop\Details\Data\DetailData;
use Laraloop\Details\Entries\Entry;

final class Detail
{
    /** @var list<Entry> */
    private array $entries = [];

    public static function make(): self
    {
        return new self;
    }

    /** @param list<Entry> $entries */
    public function entries(array $entries): self
    {
        $keys = array_map(fn (Entry $entry) => $entry->key, $entries);
        if (count($keys) !== count(array_unique($keys))) {
            throw new InvalidArgumentException('Duplicate entry key.');
        }
        $this->entries = $entries;

        return $this;
    }

    public function toData(Model $record): DetailData
    {
        return new DetailData(array_map(fn (Entry $entry) => $entry->toData($record), $this->entries));
    }
}
