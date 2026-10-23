import { useState } from 'react';
import {
  Button,
  EmptyState,
  VStack,
  Toolbar,
  Text,
  HStack,
} from '@astryxdesign/core';
import { router } from '@inertiajs/react';
import { ActionList } from '../actions/ActionList';
import { useActions } from '../actions/useActions';
import {
  datasetKey,
  selectionActive,
  selectionSummary,
} from '../actions/selection';
import type { BulkSelection, ActionOrigin } from '../actions/types';
import { AppShell } from '../layout/AppShell';
import { ResourceTable } from '../tables/ResourceTable';
import { TableFilters } from '../tables/TableFilters';
import {
  tableQueryParameters,
  type TableQueryChange,
} from '../tables/tableQuery';
import type { TableData } from '../tables/types';
import type { TableQueryData } from '../filters/types';
import type { PageProps } from './types';

type Props = PageProps & {
  table: TableData | null;
  tableQuery: TableQueryData;
};
export function ResourceIndex(page: Props) {
  return (
    <IndexInstance key={`${page.panel.key}|${page.resource.key}`} {...page} />
  );
}
function IndexInstance(page: Props) {
  // Keep only an in-flight selection so consecutive native confirmations compose.
  // Every server/history props change replaces it, including navigation to another resource.
  const [pending, setPending] = useState({
    source: page.tableQuery,
    filters: page.tableQuery.filters,
    requestedSort: page.tableQuery.requestedSort,
  });
  const current =
    pending.source === page.tableQuery
      ? pending
      : {
          source: page.tableQuery,
          filters: page.tableQuery.filters,
          requestedSort: page.tableQuery.requestedSort,
        };
  if (pending.source !== page.tableQuery) setPending(current);
  const dataset = datasetKey(
    page.panel.key,
    page.resource.key,
    page.tableQuery.filters,
  );
  const [selectionState, setSelectionState] = useState<{
    dataset: string;
    value: BulkSelection;
  }>({ dataset, value: { mode: 'ids', ids: [] } });
  const selection =
    selectionState.dataset === dataset
      ? selectionState.value
      : { mode: 'ids' as const, ids: [] };
  if (selectionState.dataset !== dataset)
    setSelectionState({ dataset, value: selection });
  const setSelection = (value: BulkSelection) =>
    setSelectionState({ dataset, value });
  const selected = selectionActive(selection);
  const [visits, setVisits] = useState(0);
  const origin: ActionOrigin = {
    page: 'index',
    query: {
      filters: JSON.stringify(page.tableQuery.filters),
      sort: page.tableQuery.requestedSort,
      page: page.table?.pagination.page ?? 1,
    },
  };
  const originUrl =
    page.links.index +
    '?' +
    new URLSearchParams({
      filters: origin.query.filters,
      page: String(origin.query.page),
      ...(origin.query.sort ? { sort: origin.query.sort } : {}),
    });
  const actions = useActions({
    origin,
    originUrl,
    ui: page.ui,
    selection,
    onSuccess: () => setSelection({ mode: 'ids', ids: [] }),
  });
  const busy = visits > 0 || actions.processing;
  const visit = (change: TableQueryChange) => {
    if (actions.processing) return;
    const parameters = tableQueryParameters(
      selected ? page.tableQuery : current,
      change,
    );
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
    router.get(page.links.index, parameters, {
      preserveScroll: true,
      preserveState: true,
      onStart: () => setVisits((count) => count + 1),
      onFinish: () => setVisits((count) => Math.max(0, count - 1)),
    });
  };
  return (
    <AppShell
      page={page}
      title={page.resource.label}
      actions={
        <ActionList
          actions={page.actions.header}
          onAction={actions.open}
          disabled={busy || !page.tableQuery.valid}
          moreLabel={page.ui.moreActions}
        />
      }
    >
      <VStack gap={4}>
        {actions.error}
        <Toolbar
          className="laraloop-table-toolbar"
          label={page.ui.tableActions}
          startContent={
            <div className="laraloop-table-controls">
              {selected ? (
                <VStack gap={2} className="laraloop-selection">
                  <Text>{selectionSummary(selection, page.ui)}</Text>
                  <ActionList
                    actions={page.actions.bulk}
                    onAction={actions.open}
                    disabled={busy}
                    moreLabel={page.ui.moreActions}
                  />
                  <HStack gap={2} wrap="wrap">
                    {selection.mode === 'ids' && (
                      <Button
                        label={page.ui.selectAllResults}
                        variant="ghost"
                        isDisabled={busy}
                        onClick={() =>
                          setSelection({ mode: 'all', excluded: [] })
                        }
                      />
                    )}
                    <Button
                      label={page.ui.clearSelection}
                      variant="ghost"
                      isDisabled={busy}
                      onClick={() => setSelection({ mode: 'ids', ids: [] })}
                    />
                  </HStack>
                </VStack>
              ) : (
                <TableFilters
                  query={page.tableQuery}
                  filters={current.filters}
                  onChange={(filters) => visit({ filters })}
                />
              )}
            </div>
          }
        />
        {page.table ? (
          <ResourceTable
            table={page.table}
            onAction={actions.open}
            disabled={busy}
            selection={page.actions.bulk.length ? selection : undefined}
            onSelection={setSelection}
            ui={page.ui}
            effectiveSort={page.tableQuery.effectiveSort}
            onSort={(sort) => visit({ sort })}
            onPage={(number) => visit({ page: number })}
          />
        ) : (
          <>
            <EmptyState title={page.ui.invalidCriteria} />
            <Button
              label={page.ui.resetCriteria}
              onClick={() => visit({ reset: true })}
            />
          </>
        )}
        {actions.surface}
      </VStack>
    </AppShell>
  );
}
