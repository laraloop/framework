<?php

declare(strict_types=1);

namespace Laraloop\Support\Concerns;

use Closure;
use Laraloop\Resources\ResourceConfiguration;
use Laraloop\Tables\Table;

/** @internal Table configuration shared by collection relations. */
trait ConfiguresRelatedTable
{
    /** @var Table|(Closure(Table): Table)|null */
    private Table|Closure|null $tableOverride = null;

    /** @param Table|Closure(Table): Table $table */
    public function table(Table|Closure $table): static
    {
        $this->tableOverride = $table;

        return $this;
    }

    public function tableDefinition(ResourceConfiguration $config): Table
    {
        if ($this->tableOverride instanceof Table) {
            return clone $this->tableOverride;
        }
        $table = clone $config->resource->table();

        return $this->tableOverride === null ? $table : ($this->tableOverride)($table);
    }
}
