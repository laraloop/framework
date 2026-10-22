<?php

declare(strict_types=1);

namespace Laraloop\Tables;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Laraloop\Tables\Columns\Column;
use Laraloop\Tables\Data\RowData;
use Laraloop\Tables\Data\TableData;

final class Table
{
    /** @var list<Column> */
    private array $columns = [];

    public static function make(): self
    {
        return new self;
    }

    /** @param list<Column> $columns */
    public function columns(array $columns): self
    {
        $keys = array_map(fn (Column $column) => $column->key, $columns);
        if (count($keys) !== count(array_unique($keys))) {
            throw new InvalidArgumentException('Duplicate column key.');
        }
        $this->columns = $columns;

        return $this;
    }

    /** @param iterable<Model> $records
     * @param array{page:int, perPage:int, total:int} $pagination */
    public function toData(iterable $records, array $pagination): TableData
    {
        $rows = [];
        foreach ($records as $record) {
            $cells = [];
            foreach ($this->columns as $column) {
                $cells[$column->key] = $column->cellData($record);
            }
            $rows[] = new RowData((string) $record->getRouteKey(), $cells);
        }

        return new TableData(array_map(fn (Column $column) => $column->toData(), $this->columns), $rows, $pagination);
    }
}
