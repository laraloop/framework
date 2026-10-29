<?php

declare(strict_types=1);

namespace Laraloop\Layouts;

final class Card
{
    private ?string $label = null;

    private ?string $description = null;

    /** @var array<mixed> */
    private array $schema = [];

    private function __construct() {}

    public static function make(): self
    {
        return new self;
    }

    public function label(string $label): self
    {
        $this->label = $label;

        return $this;
    }

    public function description(?string $description): self
    {
        $this->description = $description;

        return $this;
    }

    /** @param array<mixed> $nodes */
    public function schema(array $nodes): self
    {
        $this->schema = $nodes;

        return $this;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    /** @return array<mixed> */
    public function getSchema(): array
    {
        return $this->schema;
    }
}
