<?php

declare(strict_types=1);

namespace Laraloop\Layouts;

use InvalidArgumentException;

final class Grid
{
    /** @var int|array{minWidth: int|float, max: int} */
    private int|array $columns = 1;

    /** @var array<mixed> */
    private array $schema = [];

    public static function make(): self
    {
        return new self;
    }

    /** @param int|array<mixed> $columns */
    public function columns(int|array $columns): self
    {
        if (is_int($columns) && $columns > 0) {
            $this->columns = $columns;
        } elseif (is_array($columns) && count($columns) === 2 && isset($columns['minWidth'], $columns['max']) &&
            (is_int($columns['minWidth']) || is_float($columns['minWidth'])) &&
            is_finite((float) $columns['minWidth']) && $columns['minWidth'] > 0 &&
            is_int($columns['max']) && $columns['max'] > 0) {
            $this->columns = ['minWidth' => $columns['minWidth'], 'max' => $columns['max']];
        } else {
            throw new InvalidArgumentException('Grid.columns requires a positive integer or positive minWidth and integer max.');
        }

        return $this;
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

    /** @return int|array{minWidth: int|float, max: int} */
    public function getColumns(): int|array
    {
        return $this->columns;
    }
}
