import type { ColumnData, RowData } from './types';

export const ACTION_COLUMN_KEY = 'laraloop:actions';
export const dataColumnKey = (key: string) => `data:${key}`;

export function columnIdentity(column: ColumnData) {
  return {
    key: dataColumnKey(column.key),
    header: column.label,
    sortable: column.sortable ? { sortKey: column.key } : false,
  };
}

export function hasRowActions(rows: readonly RowData[]) {
  return rows.some((row) => row.actions.length > 0);
}
