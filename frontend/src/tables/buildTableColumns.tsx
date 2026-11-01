import type { ComponentType } from 'react';
import { proportional, type TableColumn } from '@astryxdesign/core/Table';
import type { CellProps, ColumnData, RowData } from './types';
import { columnIdentity } from './columnIdentity';

export function buildTableColumns(
  columns: ColumnData[],
  resolve: (type: string) => ComponentType<CellProps>,
): TableColumn<RowData>[] {
  return columns.map((column) => ({
    ...columnIdentity(column),
    width: proportional(1, { minWidth: 140 }),
    renderCell: (item) => {
      const Cell = resolve(column.type);
      return <Cell column={column} cell={item.cells[column.key]} />;
    },
  }));
}
