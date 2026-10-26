import { useMediaQuery } from '@astryxdesign/core/hooks';
import { ActionButton } from '../../actions/ActionButton';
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
import { selectionActive } from '../../actions/selection';
import type { ActionOrigin, BulkSelection } from '../../actions/types';
import { ResourceLayout } from '../../layout/ResourceLayout';
import { ResourceTable } from '../../tables/ResourceTable/ResourceTable';
import { TableFilters } from '../../tables/TableFilters';
import type { TableData } from '../../tables/types';
import type { TableQueryData } from '../../filters/types';
import type { PageProps } from '../types';

type Props = PageProps & {
  table: TableData | null;
  tableQuery: TableQueryData;
  selectionView: BulkSelection | null;
};
export function ResourceIndexPage(page: Props) {
  return (
    <IndexInstance key={`${page.panel.key}|${page.resource.key}`} {...page} />
  );
}
function IndexInstance(page: Props) {
  const compact = useMediaQuery('(max-width: 1024px)');
  const primary = page.actions.header.find((action) => action.primary);
  const standalone = page.actions.header.filter((action) => !action.primary);
  const view = useTableView(
    page.table?.columns ?? [],
    hasRowActions(page.table?.rows ?? []),
  );
  const { selection, setSelection } = useResourceSelection({
    panelKey: page.panel.key,
    resourceKey: page.resource.key,
    filters: page.tableQuery.filters,
    selectionView: page.selectionView,
  });
  const origin: ActionOrigin = {
    page: 'index',
    query: {
      filters: JSON.stringify(page.tableQuery.filters),
      sort: page.tableQuery.requestedSort,
      page: page.table?.pagination.page ?? 1,
      ...(page.selectionView
        ? { selection: JSON.stringify(page.selectionView) }
        : {}),
    },
  };
  const originUrl =
    page.links.index +
    '?' +
    new URLSearchParams({
      filters: origin.query.filters,
      page: String(origin.query.page),
      ...(origin.query.selection ? { selection: origin.query.selection } : {}),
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
    selectionView: page.selectionView,
    filtersLocked: selection.mode === 'all' || page.selectionView !== null,
    blocked: actions.processing,
  });
  const busy = query.navigating || actions.processing;
  const changeSelection = (value: BulkSelection) => {
    if (busy) return;
    setSelection(value);
    if (page.selectionView)
      query.visit({ selection: selectionActive(value) ? value : null });
  };
  return (
    <ResourceLayout
      page={page}
      title={page.resource.label}
      primary={
        primary ? (
          <ActionButton
            action={primary}
            onAction={actions.open}
            disabled={busy || !page.tableQuery.valid}
            primary
          />
        ) : null
      }
      actions={
        !compact && (
          <ActionList
            actions={standalone}
            onAction={actions.open}
            disabled={busy || !page.tableQuery.valid}
            moreLabel={page.ui.more}
            align="end"
            overflowTrigger="label"
          />
        )
      }
    >
      <VStack gap={4}>
        <ActionError message={actions.error} />
        <VStack gap={3}>
          <ResourceTableToolbar
            selection={selection}
            actions={page.actions.bulk}
            standalone={standalone}
            compact={compact}
            onAction={actions.open}
            onSelectAll={() =>
              changeSelection({
                mode: 'all',
                included:
                  selection.mode === 'ids' ? selection.ids : selection.included,
                excluded: [],
              })
            }
            showingSelected={page.selectionView !== null}
            onShowSelected={(show) =>
              query.visit({ selection: show ? selection : null })
            }
            onClear={() => changeSelection({ mode: 'ids', ids: [] })}
            disabled={busy || !page.tableQuery.valid}
            ui={page.ui}
            search={
              <TableFilters
                query={page.tableQuery}
                filters={query.filters}
                readOnly={
                  selection.mode === 'all' || page.selectionView !== null
                }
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
              onSelection={changeSelection}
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
                isDisabled={busy}
                onClick={() => {
                  setSelection({ mode: 'ids', ids: [] });
                  query.visit({ reset: true });
                }}
              />
            </>
          )}
        </VStack>
        <ActionSurface actions={actions} ui={page.ui} originUrl={originUrl} />
      </VStack>
    </ResourceLayout>
  );
}
