<?php

declare(strict_types=1);

namespace Laraloop\Tables;

use Illuminate\Database\Eloquent\Model;
use Laraloop\Reading\Contracts\PreparesReadValues;
use Laraloop\Reading\ResourceReadContext;
use Laraloop\Tables\Columns\Column;
use Laraloop\Tables\Data\ColumnData;
use Laraloop\Tables\Data\RowData;

/** @internal Shared presentation data, without Resource operations. */
final class TableCells
{
    /** @param list<Column> $columns
     * @return list<ColumnData> */
    public static function columns(array $columns, ?ResourceReadContext $context = null): array
    {
        foreach ($columns as $column) {
            if ($column instanceof PreparesReadValues) {
                $column->validateReadContext($context);
            }
        }

        return array_map(fn (Column $column) => $column->toData(), $columns);
    }

    /** @param list<Column> $columns
     * @param iterable<Model> $records
     * @return list<RowData> */
    public static function rows(array $columns, iterable $records, ?ResourceReadContext $context = null): array
    {
        $records = is_array($records) ? array_values($records) : iterator_to_array($records, false);
        $prepared = [];
        foreach ($columns as $column) {
            if ($column instanceof PreparesReadValues) {
                $prepared[$column->key] = $column->prepareReadValues($records, $context);
            }
        }
        $rows = [];
        foreach ($records as $index => $record) {
            $cells = [];
            foreach ($columns as $column) {
                $cells[$column->key] = $column instanceof PreparesReadValues ? $prepared[$column->key][$index] : $column->cellData($record);
            }
            $rows[] = new RowData((string) $record->getRouteKey(), $cells);
        }

        return $rows;
    }
}
