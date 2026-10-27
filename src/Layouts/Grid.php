<?php

declare(strict_types=1);

namespace Laraloop\Layouts;

use InvalidArgumentException;

final class Grid
{
    /** @var int|array{minWidth: int|float, max?: int, repeat?: 'fill'|'fit'} */
    private int|array $columns = 1;

    private ?string $align = null;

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
        } elseif (is_array($columns) && isset($columns['minWidth']) &&
            array_diff(array_keys($columns), ['minWidth', 'max', 'repeat']) === [] &&
            (is_int($columns['minWidth']) || is_float($columns['minWidth'])) &&
            is_finite((float) $columns['minWidth']) && $columns['minWidth'] > 0 &&
            (! array_key_exists('max', $columns) || (is_int($columns['max']) && $columns['max'] > 0)) &&
            (! array_key_exists('repeat', $columns) || in_array($columns['repeat'], ['fill', 'fit'], true))) {
            $this->columns = ['minWidth' => $columns['minWidth']];
            if (isset($columns['max'])) {
                $this->columns['max'] = $columns['max'];
            }
            if (isset($columns['repeat'])) {
                $this->columns['repeat'] = $columns['repeat'];
            }
        } else {
            throw new InvalidArgumentException('Grid.columns requires a positive integer or positive finite minWidth, optional positive integer max and repeat fill/fit.');
        }

        return $this;
    }

    public function align(string $align): self
    {
        if (! in_array($align, ['start', 'center', 'end', 'stretch'], true)) {
            throw new InvalidArgumentException('Grid.align requires start, center, end or stretch.');
        }
        $this->align = $align;

        return $this;
    }

    public function getAlign(): ?string
    {
        return $this->align;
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

    /** @return int|array{minWidth: int|float, max?: int, repeat?: 'fill'|'fit'} */
    public function getColumns(): int|array
    {
        return $this->columns;
    }
}
