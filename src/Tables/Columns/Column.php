<?php

declare(strict_types=1);

namespace Laraloop\Tables\Columns;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Laraloop\Tables\Data\ColumnData;

abstract class Column
{
    protected ?string $label = null;

    private bool $sortable = false;

    private ?int $width = null;

    private ?int $minWidth = null;

    public function width(?int $pixels): static
    {
        if ($pixels !== null && $pixels <= 0) {
            throw new InvalidArgumentException("Column [{$this->key}] width must be positive.");
        }
        $this->width = $pixels;

        return $this;
    }

    public function minWidth(?int $pixels): static
    {
        if ($pixels !== null && $pixels <= 0) {
            throw new InvalidArgumentException("Column [{$this->key}] minWidth must be positive.");
        }
        $this->minWidth = $pixels;

        return $this;
    }

    /** @return array<string, mixed> */
    protected function props(): array
    {
        return [];
    }

    public function sortable(bool $sortable = true): static
    {
        $this->sortable = $sortable;

        return $this;
    }

    public function isSortable(): bool
    {
        return $this->sortable;
    }

    final public function __construct(public readonly string $key) {}

    public static function make(string $key): static
    {
        return new static($key);
    }

    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    abstract public function type(): string;

    public function toData(): ColumnData
    {
        if ($this->width !== null && $this->minWidth !== null && $this->minWidth > $this->width) {
            throw new InvalidArgumentException("Column [{$this->key}] minWidth cannot exceed width.");
        }

        return new ColumnData($this->key, $this->type(), $this->label ?? $this->key, $this->props(), $this->sortable, $this->width, $this->minWidth);
    }

    protected function resolveValue(Model $record): mixed
    {
        return $record->getAttribute($this->key);
    }

    /** @return array<string, mixed> */
    abstract public function cellData(Model $record): array;
}
