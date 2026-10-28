import { useState } from 'react';
import { router } from '@inertiajs/react';
import {
  tableQueryParameters,
  type TableQueryChange,
} from './tableQueryParameters';
import type { TableQueryData } from '../filters/types';

export function useTableQuery({
  query,
  url,
  blocked,
}: {
  query: TableQueryData;
  url: string;
  blocked: boolean;
}) {
  // Keep only in-flight criteria so consecutive native confirmations compose.
  // Every server/history props change replaces it, including navigation to another resource.
  const [pending, setPending] = useState({
    source: query,
    filters: query.filters,
    requestedSort: query.requestedSort,
    requestedPerPage: query.requestedPerPage,
  });
  const current =
    pending.source === query
      ? pending
      : {
          source: query,
          filters: query.filters,
          requestedSort: query.requestedSort,
          requestedPerPage: query.requestedPerPage,
        };
  if (pending.source !== query) setPending(current);
  const [visits, setVisits] = useState(0);
  const visit = (change: TableQueryChange) => {
    if (blocked) return;
    const parameters = tableQueryParameters(current, change);
    setPending({
      ...current,
      filters:
        'reset' in change
          ? []
          : 'filters' in change
            ? [...change.filters]
            : current.filters,
      requestedPerPage:
        'reset' in change
          ? null
          : 'perPage' in change
            ? change.perPage
            : current.requestedPerPage,
      requestedSort:
        'reset' in change
          ? null
          : 'sort' in change
            ? change.sort
            : current.requestedSort,
    });
    router.get(url, parameters, {
      preserveScroll: true,
      preserveState: true,
      onStart: () => setVisits((count) => count + 1),
      onFinish: () => setVisits((count) => Math.max(0, count - 1)),
    });
  };
  return { filters: current.filters, visit, navigating: visits > 0 };
}
