<?php

declare(strict_types=1);

namespace Laraloop\Actions;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Laraloop\Resources\ResourceConfiguration;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Table;

final class AttachAction extends Action
{
    private ?Table $table = null;

    /** @var (Closure(Builder<Model>, Request): mixed)|null */
    private ?Closure $queryCallback = null;

    public static function make(string $name = 'attach'): static
    {
        return new self($name);
    }

    protected function setUp(): void
    {
        $this->label(__('laraloop::messages.attach'));
    }

    public function table(Table $table): static
    {
        $table->assertAttachCompatible();
        $this->table = clone $table;

        return $this;
    }

    /** Customize candidates; group orWhere clauses to preserve other conditions. Return value ignored.
     * @param Closure(Builder<Model>, Request): mixed $callback */
    public function query(Closure $callback): static
    {
        $this->queryCallback = $callback;

        return $this;
    }

    /** @internal
     * @param Builder<Model> $query */
    public function applyQuery(Builder $query, Request $request): void
    {
        if ($this->queryCallback !== null) {
            ($this->queryCallback)($query, $request);
        }
    }

    /** @internal */
    public function tableDefinition(ResourceConfiguration $config): Table
    {
        return $this->table !== null ? clone $this->table : Table::make()
            ->columns([TextColumn::make('__record_title')->label($config->resource->singularLabel())->formatUsing(fn ($value, Model $record) => $config->resource->recordTitle($record))])
            ->searchable($config->resource->table()->searchAttributes());
    }
}
