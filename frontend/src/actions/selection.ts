import type { TranslatorFn } from '@astryxdesign/core/i18n';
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
  t: TranslatorFn,
): string {
  return selection.mode === 'all'
    ? selection.excluded.length
      ? t('@laraloop.selection.all_excluded', {
          count: selection.excluded.length,
        })
      : t('@laraloop.selection.all_selected')
    : t('@laraloop.selection.selected', { count: selection.ids.length });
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
