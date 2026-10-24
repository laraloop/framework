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

export function moveColumn(
  keys: readonly string[],
  key: string,
  direction: -1 | 1,
) {
  const index = keys.indexOf(key);
  const destination = index + direction;
  if (index < 0 || destination < 0 || destination >= keys.length) return keys;
  const next = [...keys];
  [next[index], next[destination]] = [next[destination], next[index]];
  return next;
}

export function stickyEdges(
  keys: readonly string[],
  start: boolean,
  end: boolean,
  compact: boolean,
) {
  if (compact || keys.length === 0) return { startKeys: [], endKeys: [] };
  return {
    startKeys: start ? [keys[0]] : [],
    // A sole data column cannot be pinned twice. Start takes precedence.
    endKeys: end && (!start || keys.length > 1) ? [keys[keys.length - 1]] : [],
  };
}
