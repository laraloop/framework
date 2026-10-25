import type { PowerSearchFilter } from '@astryxdesign/core/PowerSearch';
import type { TableQueryData } from '../filters/types';
export type TableQueryChange =
  | { filters: readonly PowerSearchFilter[] }
  | { sort: string }
  | { page: number }
  | { reset: true };
export function tableQueryParameters(
  query: Pick<TableQueryData, 'filters' | 'requestedSort'>,
  change: TableQueryChange,
): Record<string, string | number> {
  if ('reset' in change) return {};
  const filters = 'filters' in change ? change.filters : query.filters;
  const sort = 'sort' in change ? change.sort : query.requestedSort;
  return {
    ...(filters.length ? { filters: JSON.stringify(filters) } : {}),
    ...(sort !== null ? { sort } : {}),
    ...('page' in change && change.page > 1 ? { page: change.page } : {}),
  };
}
