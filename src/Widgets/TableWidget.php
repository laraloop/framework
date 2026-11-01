<?php

declare(strict_types=1);

namespace Laraloop\Widgets;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Laraloop\Tables\Data\ColumnData;
use Laraloop\Tables\Data\RowData;
use Laraloop\Tables\Table;
use Laraloop\Tables\TableCells;

class TableWidget extends Widget
{
    /** @var Builder<Model>|Closure|null */
    private Builder|Closure|null $query = null;

    private string $dateColumn = 'created_at';

    private ?Table $table = null;

    private ?string $linkLabel = null;

    private string|Closure|null $linkUrl = null;

    public function type(): string
    {
        return 'table';
    }

    /** @param Builder<Model>|Closure $query */
    public function query(Builder|Closure $query, string $dateColumn = 'created_at'): static
    {
        $this->query = $query;
        $this->dateColumn = $dateColumn;

        return $this;
    }

    public function table(Table $table): static
    {
        $this->table = $table;

        return $this;
    }

    public function link(string $label, string|Closure $url): static
    {
        $this->linkLabel = $label;
        $this->linkUrl = $url;

        return $this;
    }

    protected function resolveData(WidgetContext $context): array
    {
        if ($this->query === null || $this->table === null) {
            throw new InvalidArgumentException('TableWidget requires query and table.');
        }
        $this->table->assertWidgetCompatible();
        $source = $this->query instanceof Closure ? ($this->query)($context) : $this->query;
        if (! $source instanceof Builder) {
            throw new InvalidArgumentException('TableWidget query must return an Eloquent builder.');
        }
        $query = clone $source;
        $context->period?->constrain($query, $query->getModel()->qualifyColumn($this->dateColumn));
        $columns = $this->table->getColumns();
        $rows = TableCells::rows($columns, $query->get());
        $url = $this->linkUrl instanceof Closure ? ($this->linkUrl)($context) : $this->linkUrl;
        if ($url !== null && ! is_string($url)) {
            throw new InvalidArgumentException('TableWidget link must return a URL string.');
        }

        return ['columns' => array_map(fn (ColumnData $column) => $column->toArray(), TableCells::columns($columns)),
            'rows' => array_map(fn (RowData $row) => $row->toArray(), $rows),
            'link' => $url === null ? null : ['label' => $this->linkLabel, 'url' => $url]];
    }
}
