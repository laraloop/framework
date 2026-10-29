<?php

declare(strict_types=1);

namespace Laraloop\Tables\Data;

final class TableData
{
    /** @param list<ColumnData> $columns
     * @param list<RowData> $rows
     * @param array{page:int, perPage:int, total:int, pageSizeOptions:list<int>} $pagination */
    public function __construct(public array $columns, public array $rows, public array $pagination, public ?string $rowAction = null) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return ['rowAction' => $this->rowAction, 'columns' => array_map(fn (ColumnData $column) => $column->toArray(), $this->columns), 'rows' => array_map(fn (RowData $row) => $row->toArray(), $this->rows), 'pagination' => $this->pagination];
    }
}
