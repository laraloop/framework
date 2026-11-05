import { useState } from 'react';
import { useActions } from '../actions/useActions';
import { normalizeSelection } from '../actions/selection';
import type { ActionOrigin, BulkSelection } from '../actions/types';
import type { TableQueryData } from '../filters/types';
import { hasRowActions } from './columnIdentity';
import { useTableQuery } from './useTableQuery';
import { useTableSelection } from './useTableSelection';
import { useTableView } from './useTableView';
import type { TableData } from './types';

export function useResourceTableController({
  contextKey,
  listUrl,
  originUrl: returnUrl,
  table,
  tableQuery,
}: {
  contextKey: readonly string[];
  listUrl: string;
  originUrl?: string;
  table: TableData | null;
  tableQuery: TableQueryData;
}) {
  const [advanced, setAdvanced] = useState(false);
  const view = useTableView(
    table?.columns ?? [],
    hasRowActions(table?.rows ?? []),
  );
  const { selection, setSelection } = useTableSelection({
    contextKey,
    query: tableQuery,
  });
  const origin: ActionOrigin = {
    page: 'index',
    query: {
      filters: JSON.stringify(tableQuery.filters),
      sort: tableQuery.requestedSort,
      ...(tableQuery.requestedPerPage !== null
        ? { per_page: tableQuery.requestedPerPage }
        : {}),
      page: table?.pagination.page ?? 1,
    },
  };
  const originUrl =
    returnUrl ??
    listUrl +
      '?' +
      new URLSearchParams({
        filters: origin.query.filters,
        page: String(origin.query.page),
        ...(origin.query.per_page !== undefined
          ? { per_page: String(origin.query.per_page) }
          : {}),
        ...(origin.query.sort ? { sort: origin.query.sort } : {}),
      });
  const actions = useActions({
    origin,
    selection,
    onSuccess: () => setSelection({ mode: 'ids', ids: [] }),
  });
  const query = useTableQuery({
    query: tableQuery,
    url: listUrl,
    blocked: actions.processing,
  });
  const busy = query.navigating || actions.processing;
  const changeSelection = (value: BulkSelection) => {
    if (busy) return;
    setSelection(
      table
        ? normalizeSelection(value, table.rows, table.pagination.total)
        : value,
    );
  };
  return {
    advanced,
    setAdvanced,
    view,
    selection,
    setSelection,
    actions,
    query,
    busy,
    changeSelection,
    originUrl,
  };
}
