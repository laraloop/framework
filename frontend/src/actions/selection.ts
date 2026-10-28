import type { BulkSelection } from './types';
export function isSelected(selection: BulkSelection, key: string): boolean {
  return selection.mode === 'all'
    ? !selection.excluded.includes(key)
    : selection.ids.includes(key);
}
export function selectKeys(
  selection: BulkSelection,
  keys: string[],
  selected: boolean,
): BulkSelection {
  const values = new Set(
    selection.mode === 'all' ? selection.excluded : selection.ids,
  );
  const add = selection.mode === 'all' ? !selected : selected;
  for (const key of keys) {
    if (add) values.add(key);
    else values.delete(key);
  }
  return selection.mode === 'all'
    ? { ...selection, excluded: [...values] }
    : { mode: 'ids', ids: [...values] };
}
export function datasetKey(
  context: readonly string[],
  filters: unknown,
): string {
  return JSON.stringify([context, filters]);
}
export function selectionActive(selection: BulkSelection): boolean {
  return selection.mode === 'all' || selection.ids.length > 0;
}
export function selectionSummary(
  selection: BulkSelection,
  ui: {
    selected: string;
    allSelected: string;
    excluded: string;
  },
): string {
  return selection.mode === 'all'
    ? `${ui.allSelected}${selection.excluded.length ? ` · ${ui.excluded.replace(':count', String(selection.excluded.length))}` : ''}`
    : ui.selected.replace(':count', String(selection.ids.length));
}

export function normalizeSelection(
  selection: BulkSelection,
  rows: readonly { key: string }[],
  total: number,
): BulkSelection {
  const allExcluded =
    selection.mode === 'all' &&
    rows.length > 0 &&
    rows.length === total &&
    rows.every((row) => selection.excluded.includes(row.key));
  return allExcluded ? { mode: 'ids', ids: [] } : selection;
}
