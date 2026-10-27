import type { RelationQueryData, RelationQueryChange } from './types';
export function relationQueryParameters(
  query: Pick<RelationQueryData, 'requestedSort' | 'requestedPerPage'>,
  change: RelationQueryChange,
): Record<string, string | number> {
  if ('reset' in change) return {};
  const sort = 'sort' in change ? change.sort : query.requestedSort;
  const perPage = 'perPage' in change ? change.perPage : query.requestedPerPage;
  return {
    ...(sort !== null ? { sort } : {}),
    ...(perPage !== null ? { per_page: perPage } : {}),
    ...('page' in change && change.page > 1 ? { page: change.page } : {}),
  };
}
