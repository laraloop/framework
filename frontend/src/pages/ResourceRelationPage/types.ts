import type { TableQueryData } from '../../filters/types';
export type RelationQueryData = Pick<
  TableQueryData,
  'requestedSort' | 'requestedPerPage' | 'effectiveSort' | 'valid' | 'errors'
>;
export type RelationQueryChange =
  { page: number } | { perPage: number } | { sort: string } | { reset: true };
