<?php

declare(strict_types=1);

namespace Laraloop\Support\Concerns;

use InvalidArgumentException;

trait RelationListOverflow
{
    /** @var array{minVisibleItems:int,maxVisibleItems:?int,maxRows:int}|null */
    private ?array $overflow = null;

    public function overflow(bool $enabled = true, int $minVisibleItems = 0, ?int $maxVisibleItems = null, int $maxRows = 1): static
    {
        if ($minVisibleItems < 0 || ($maxVisibleItems !== null && $maxVisibleItems < 0) || $maxRows < 1) {
            throw new InvalidArgumentException('Relation list requires nonnegative item limits and at least one row.');
        }
        $this->overflow = $enabled ? compact('minVisibleItems', 'maxVisibleItems', 'maxRows') : null;

        return $this;
    }

    /** @return array<string,mixed> */
    protected function props(): array
    {
        return $this->overflow === null ? [] : ['overflow' => $this->overflow];
    }
}
