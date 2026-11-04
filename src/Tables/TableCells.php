<?php

declare(strict_types=1);

namespace Laraloop\Tables;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Laraloop\Tables\Columns\Column;
use Laraloop\Tables\Data\ColumnData;
use Laraloop\Tables\Data\RowData;
use Laraloop\Uploads\FileReadContext;
use Laraloop\Uploads\StoredFilePresentation;

/** @internal Shared presentation data, without Resource operations. */
final class TableCells
{
    /** @param list<Column> $columns
     * @return list<ColumnData> */
    public static function columns(array $columns, ?FileReadContext $context = null): array
    {
        foreach ($columns as $column) {
            if ($column instanceof StoredFilePresentation && $column->requiresFileContext() && $context === null) {
                throw new InvalidArgumentException('Stored file columns require a Resource context.');
            }
        }

        return array_map(fn (Column $column) => $column->toData(), $columns);
    }

    /** @param list<Column> $columns
     * @param iterable<Model> $records
     * @return list<RowData> */
    public static function rows(array $columns, iterable $records, ?FileReadContext $context = null): array
    {
        $rows = [];
        foreach ($records as $record) {
            $cells = [];
            foreach ($columns as $column) {
                $cells[$column->key] = $column instanceof StoredFilePresentation ? $column->contentFor($record, $context) : $column->cellData($record);
            }
            $rows[] = new RowData((string) $record->getRouteKey(), $cells);
        }

        return $rows;
    }
}
