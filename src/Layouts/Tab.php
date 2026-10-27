<?php

declare(strict_types=1);

namespace Laraloop\Layouts;

final class Tab
{
    private ?string $label = null;

    public function label(string $label): self
    {
        $this->label = $label;

        return $this;
    }

    public function getLabel(): string
    {
        return $this->label ?? $this->key;
    }

    /** @var array<mixed> */
    private array $schema = [];

    private function __construct(public readonly string $key) {}

    public static function make(string $key): self
    {
        return new self($key);
    }

    /** @param array<mixed> $nodes */
    public function schema(array $nodes): self
    {
        $this->schema = $nodes;

        return $this;
    }

    /** @return array<mixed> */
    public function getSchema(): array
    {
        return $this->schema;
    }
}
