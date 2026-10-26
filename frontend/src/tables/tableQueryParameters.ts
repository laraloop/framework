import type { PowerSearchFilter } from '@astryxdesign/core/PowerSearch';
import type { BulkSelection } from '../actions/types';
import type { TableQueryData } from '../filters/types';
export type TableQueryChange =
  | { filters: readonly PowerSearchFilter[] }
  | { sort: string }
  | { page: number }
  | { reset: true }
  | { selection: BulkSelection | null };
export function tableQueryParameters(
  query: Pick<TableQueryData, 'filters' | 'requestedSort'>,
  change: TableQueryChange,
  selectionView: BulkSelection | null = null,
): Record<string, string | number> {
  if ('reset' in change) return {};
  const selection = 'selection' in change ? change.selection : selectionView;
  const filters = 'filters' in change ? change.filters : query.filters;
  const sort = 'sort' in change ? change.sort : query.requestedSort;
  return {
    ...(selection || filters.length
      ? { filters: JSON.stringify(filters) }
      : {}),
    ...(selection ? { selection: JSON.stringify(selection) } : {}),
    ...(sort !== null ? { sort } : {}),
    ...('page' in change && change.page > 1 ? { page: change.page } : {}),
  };
}
