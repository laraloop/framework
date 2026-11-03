<?php

declare(strict_types=1);

namespace Laraloop\Support\Concerns;

use InvalidArgumentException;

trait PresentsBadgeList
{
    /** @var array<int|string, string> */
    private array $options = [];

    /** @var array{minVisibleItems: int, maxVisibleItems: ?int, maxRows: int}|null */
    private ?array $overflow = null;

    /** @param array<int|string, string> $options */
    public function options(array $options): static
    {
        $this->options = $options;

        return $this;
    }

    public function overflow(bool $enabled = true, int $minVisibleItems = 0, ?int $maxVisibleItems = null, int $maxRows = 1): static
    {
        if ($minVisibleItems < 0 || ($maxVisibleItems !== null && $maxVisibleItems < 0) || $maxRows < 1) {
            throw new InvalidArgumentException("Badge list [{$this->key}] requires nonnegative item limits and at least one row.");
        }
        $this->overflow = $enabled ? compact('minVisibleItems', 'maxVisibleItems', 'maxRows') : null;

        return $this;
    }

    public function type(): string
    {
        return 'badge-list';
    }

    /** @return array{items: list<string>} */
    protected function badgeListContent(mixed $value): array
    {
        if ($value === null) {
            return ['items' => []];
        }
        if (! is_array($value) || ! array_is_list($value)) {
            throw new InvalidArgumentException("Badge list [{$this->key}] requires a list of strings.");
        }
        $items = [];
        foreach ($value as $item) {
            if (! is_string($item)) {
                throw new InvalidArgumentException("Badge list [{$this->key}] requires a list of strings.");
            }
            $items[] = $this->options[$item] ?? $item;
        }

        return ['items' => $items];
    }

    /** @return array<string, mixed> */
    protected function props(): array
    {
        return $this->overflow === null ? [] : ['overflow' => $this->overflow];
    }
}
