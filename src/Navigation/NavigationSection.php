<?php

declare(strict_types=1);

namespace Laraloop\Navigation;

use InvalidArgumentException;

final class NavigationSection
{
    private ?string $label = null;

    /** @var list<NavigationItem> */
    private array $items = [];

    private function __construct(public readonly string $key) {}

    public static function make(string $key): self
    {
        if (trim($key) === '') {
            throw new InvalidArgumentException('Navigation section key must not be empty.');
        }

        return new self($key);
    }

    public function label(string $label): self
    {
        if (trim($label) === '') {
            throw new InvalidArgumentException('Navigation section label must not be empty.');
        }
        $this->label = $label;

        return $this;
    }

    /** @param array<mixed> $items */
    public function items(array $items): self
    {
        if (! array_is_list($items)) {
            throw new InvalidArgumentException("Navigation section {$this->key} requires a list of items.");
        }
        foreach ($items as $item) {
            if (! $item instanceof NavigationItem) {
                throw new InvalidArgumentException("Navigation section {$this->key} accepts only NavigationItem, without nesting.");
            }
        }
        $this->items = $items;

        return $this;
    }

    public function getLabel(): string
    {
        return $this->label ?? $this->key;
    }

    /** @return list<NavigationItem> */
    public function getItems(): array
    {
        return $this->items;
    }
}
