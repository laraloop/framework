import type { PowerSearchFilter } from '@astryxdesign/core/PowerSearch';
import type { TableQueryData } from '../filters/types';
export type TableQueryChange =
  | { filters: readonly PowerSearchFilter[] }
  | { sort: string }
  | { page: number }
  | { perPage: number }
  | { reset: true };
export function tableQueryParameters(
  query: Pick<TableQueryData, 'filters' | 'requestedSort' | 'requestedPerPage'>,
  change: TableQueryChange,
): Record<string, string | number> {
  if ('reset' in change) return {};
  const filters = 'filters' in change ? change.filters : query.filters;
  const sort = 'sort' in change ? change.sort : query.requestedSort;
  const perPage = 'perPage' in change ? change.perPage : query.requestedPerPage;
  return {
    ...(filters.length ? { filters: JSON.stringify(filters) } : {}),
    ...(perPage !== null ? { per_page: perPage } : {}),
    ...(sort !== null ? { sort } : {}),
    ...('page' in change && change.page > 1 ? { page: change.page } : {}),
  };
}
