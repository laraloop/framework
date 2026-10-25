import { ActionSurface } from '../../actions/ActionSurface';
import { ActionError } from '../../actions/ActionError';
import { useResourceQuery } from './useResourceQuery';
import { useResourceSelection } from './useResourceSelection';
import { ResourceTableToolbar } from '../../tables/ResourceTableToolbar';
import { TableViewOptions } from '../../tables/TableViewOptions';
import { hasRowActions } from '../../tables/columnIdentity';
import { useTableView } from '../../tables/useTableView';
import { Button, EmptyState, VStack } from '@astryxdesign/core';
import { ActionList } from '../../actions/ActionList';
import { useActions } from '../../actions/useActions';
import type { ActionOrigin } from '../../actions/types';
import { ResourceLayout } from '../../layout/ResourceLayout';
import { ResourceTable } from '../../tables/ResourceTable/ResourceTable';
import { TableFilters } from '../../tables/TableFilters';
import type { TableData } from '../../tables/types';
import type { TableQueryData } from '../../filters/types';
import type { PageProps } from '../types';

type Props = PageProps & {
  table: TableData | null;
  tableQuery: TableQueryData;
};
export function ResourceIndexPage(page: Props) {
  return (
    <IndexInstance key={`${page.panel.key}|${page.resource.key}`} {...page} />
  );
}
function IndexInstance(page: Props) {
  const view = useTableView(
    page.table?.columns ?? [],
    hasRowActions(page.table?.rows ?? []),
  );
  const { selection, setSelection, selected } = useResourceSelection({
    panelKey: page.panel.key,
    resourceKey: page.resource.key,
    filters: page.tableQuery.filters,
  });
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
    selection,
    onSuccess: () => setSelection({ mode: 'ids', ids: [] }),
  });
  const query = useResourceQuery({
    query: page.tableQuery,
    indexUrl: page.links.index,
    selected,
    blocked: actions.processing,
  });
  const busy = query.navigating || actions.processing;
  return (
    <ResourceLayout
      page={page}
      title={page.resource.label}
      actions={
        <ActionList
          actions={page.actions.header}
          onAction={actions.open}
          disabled={busy || !page.tableQuery.valid}
          moreLabel={page.ui.actions}
          align="end"
          overflowTrigger="label"
        />
      }
    >
      <VStack gap={4}>
        <ActionError message={actions.error} />
        <VStack gap={0}>
          <ResourceTableToolbar
            selection={selection}
            actions={page.actions.bulk}
            onAction={actions.open}
            onSelectAll={() => setSelection({ mode: 'all', excluded: [] })}
            onClear={() => setSelection({ mode: 'ids', ids: [] })}
            disabled={busy}
            ui={page.ui}
            search={
              <TableFilters
                query={page.tableQuery}
                filters={query.filters}
                onChange={(filters) => query.visit({ filters })}
              />
            }
            viewOptions={
              page.table && <TableViewOptions view={view} ui={page.ui} />
            }
          />
          {page.table ? (
            <ResourceTable
              table={page.table}
              view={view}
              onAction={actions.open}
              disabled={busy}
              selection={page.actions.bulk.length ? selection : undefined}
              onSelection={setSelection}
              ui={page.ui}
              effectiveSort={page.tableQuery.effectiveSort}
              onSort={(sort) => query.visit({ sort })}
              onPage={(number) => query.visit({ page: number })}
            />
          ) : (
            <>
              <EmptyState title={page.ui.invalidCriteria} />
              <Button
                label={page.ui.resetCriteria}
                onClick={() => query.visit({ reset: true })}
              />
            </>
          )}
        </VStack>
        <ActionSurface actions={actions} ui={page.ui} originUrl={originUrl} />
      </VStack>
    </ResourceLayout>
  );
}
