import { useState } from 'react';
import { router } from '@inertiajs/react';
import {
  tableQueryParameters,
  type TableQueryChange,
} from '../../tables/tableQueryParameters';
import type { TableQueryData } from '../../filters/types';

export function useResourceQuery({
  query,
  indexUrl,
  selected,
  blocked,
}: {
  query: TableQueryData;
  indexUrl: string;
  selected: boolean;
  blocked: boolean;
}) {
  // Keep only in-flight criteria so consecutive native confirmations compose.
  // Every server/history props change replaces it, including navigation to another resource.
  const [pending, setPending] = useState({
    source: query,
    filters: query.filters,
    requestedSort: query.requestedSort,
  });
  const current =
    pending.source === query
      ? pending
      : {
          source: query,
          filters: query.filters,
          requestedSort: query.requestedSort,
        };
  if (pending.source !== query) setPending(current);
  const [visits, setVisits] = useState(0);
  const visit = (change: TableQueryChange) => {
    if (blocked) return;
    const parameters = tableQueryParameters(selected ? query : current, change);
    setPending({
      ...current,
      filters:
        'reset' in change
          ? []
          : 'filters' in change
            ? [...change.filters]
            : current.filters,
      requestedSort:
        'reset' in change
          ? null
          : 'sort' in change
            ? change.sort
            : current.requestedSort,
    });
    router.get(indexUrl, parameters, {
      preserveScroll: true,
      preserveState: true,
      onStart: () => setVisits((count) => count + 1),
      onFinish: () => setVisits((count) => Math.max(0, count - 1)),
    });
  };
  return { filters: current.filters, visit, navigating: visits > 0 };
}
