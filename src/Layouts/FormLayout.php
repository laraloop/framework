<?php

declare(strict_types=1);

namespace Laraloop\Layouts;

use InvalidArgumentException;

final class FormLayout
{
    private string $direction = 'vertical';

    /** @var array<mixed> */
    private array $schema = [];

    public static function make(): self
    {
        return new self;
    }

    public function direction(string $direction): self
    {
        if (! in_array($direction, ['vertical', 'horizontal', 'horizontal-labels'], true)) {
            throw new InvalidArgumentException('FormLayout.direction must be vertical, horizontal or horizontal-labels.');
        }
        $this->direction = $direction;

        return $this;
    }

    public function getDirection(): string
    {
        return $this->direction;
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
