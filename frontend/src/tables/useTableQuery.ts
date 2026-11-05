import { useLayoutEffect, useRef, useState } from 'react';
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
  const queued = useRef<{
    criteria: typeof current;
    parameters: Record<string, string | number>;
  } | null>(null);
  useLayoutEffect(
    () => () => {
      queued.current = null;
    },
    [query, url, blocked],
  );
  const visit = (change: TableQueryChange) => {
    if (blocked) return;
    const base = queued.current?.criteria ?? current;
    const parameters = tableQueryParameters(base, change);
    const criteria = {
      ...base,
      filters:
        'reset' in change
          ? []
          : 'filters' in change
            ? [...change.filters]
            : base.filters,
      requestedPerPage:
        'reset' in change
          ? null
          : 'perPage' in change
            ? change.perPage
            : base.requestedPerPage,
      requestedSort:
        'reset' in change
          ? null
          : 'sort' in change
            ? change.sort
            : base.requestedSort,
    };
    setPending(criteria);
    if (queued.current) {
      Object.assign(queued.current, { criteria, parameters });
      return;
    }
    const submission = { criteria, parameters };
    queued.current = submission;
    // Astryx replays each draft edit synchronously. Keep every native list,
    // but send only the final criteria after this confirmation has finished.
    queueMicrotask(() => {
      if (queued.current !== submission) return;
      queued.current = null;
      router.get(url, submission.parameters, {
        preserveScroll: true,
        preserveState: true,
        onStart: () => setVisits((count) => count + 1),
        onFinish: () => setVisits((count) => Math.max(0, count - 1)),
      });
    });
  };
  return { filters: current.filters, visit, navigating: visits > 0 };
}
