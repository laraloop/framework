<?php

declare(strict_types=1);

namespace Laraloop\Tables\Columns;

use Illuminate\Database\Eloquent\Model;
use Laraloop\Tables\Data\ColumnData;

abstract class Column
{
    protected ?string $label = null;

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
        return new ColumnData($this->key, $this->type(), $this->label ?? $this->key);
    }

    protected function resolveValue(Model $record): mixed
    {
        return $record->getAttribute($this->key);
    }

    /** @return array<string, mixed> */
    abstract public function cellData(Model $record): array;
}
