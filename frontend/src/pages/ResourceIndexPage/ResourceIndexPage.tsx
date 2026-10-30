import { VStack } from '@astryxdesign/core';
import { useTranslator } from '@astryxdesign/core/i18n';
import { useState } from 'react';
import { useAppShellMobile } from '@astryxdesign/core/AppShell';
import { ResourcePagination } from '../../tables/ResourcePagination';
import { ActionButton } from '../../actions/ActionButton';
import { ActionSurface } from '../../actions/ActionSurface';
import { ActionError } from '../../actions/ActionError';
import { Feedback } from '../../notifications/Feedback';
import { ResourceTableRegion } from '../../tables/ResourceTable/ResourceTableRegion';
import { useTableQuery } from '../../tables/useTableQuery';
import { selectionActive, normalizeSelection } from '../../actions/selection';
import { useTableSelection } from '../../tables/useTableSelection';
import { TableToolbar } from '../../tables/TableToolbar';
import { BulkActionsToolbar } from '../../tables/BulkActionsToolbar';
import { TableViewOptions } from '../../tables/TableViewOptions';
import { hasRowActions } from '../../tables/columnIdentity';
import { useTableView } from '../../tables/useTableView';
import { Button, EmptyState } from '@astryxdesign/core';
import { HeaderActions } from '../../actions/HeaderActions';
import { useActions } from '../../actions/useActions';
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
};
export function ResourceIndexPage(page: Props) {
  return (
    <IndexInstance key={`${page.panel.key}|${page.resource.key}`} {...page} />
  );
}
function IndexInstance(page: Props) {
  const t = useTranslator();
  const { isMobile: compact } = useAppShellMobile();
  const [advanced, setAdvanced] = useState(false);
  const primary = page.actions.header.find((action) => action.primary);
  const standalone = page.actions.header.filter((action) => !action.primary);
  const view = useTableView(
    page.table?.columns ?? [],
    hasRowActions(page.table?.rows ?? []),
  );
  const { selection, setSelection } = useTableSelection({
    contextKey: [page.panel.key, page.resource.key],
    query: page.tableQuery,
  });
  const origin: ActionOrigin = {
    page: 'index',
    query: {
      filters: JSON.stringify(page.tableQuery.filters),
      sort: page.tableQuery.requestedSort,
      ...(page.tableQuery.requestedPerPage !== null
        ? { per_page: page.tableQuery.requestedPerPage }
        : {}),
      page: page.table?.pagination.page ?? 1,
    },
  };
  const originUrl =
    page.links.index +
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
    query: page.tableQuery,
    url: page.links.index,
    blocked: actions.processing,
  });
  const busy = query.navigating || actions.processing;
  const changeSelection = (value: BulkSelection) => {
    if (busy) return;
    setSelection(
      page.table
        ? normalizeSelection(
            value,
            page.table.rows,
            page.table.pagination.total,
          )
        : value,
    );
  };
  const hasFilters = page.tableQuery.filters.length > 0;
  const noResults = hasFilters || (page.table?.pagination.total ?? 0) > 0;
  const listErrors = page.tableQuery.errors
    .filter((error) => error.source !== 'filters')
    .map((error) => error.message)
    .join(' ');
  const emptyState = (
    <VStack padding={4}>
      <EmptyState
        title={
          !page.table
            ? t('@laraloop.table.invalid_criteria')
            : noResults
              ? t('@laraloop.table.no_results')
              : t('@laraloop.table.empty')
        }
        description={
          !page.table
            ? listErrors || t('@laraloop.table.invalid_criteria_description')
            : noResults
              ? t('@laraloop.table.no_results_description')
              : t('@laraloop.table.empty_description')
        }
        actions={
          !page.table ? (
            <Button
              label={t('@laraloop.table.reset_criteria')}
              isDisabled={busy}
              onClick={() => {
                setSelection({ mode: 'ids', ids: [] });
                query.visit({ reset: true });
              }}
            />
          ) : hasFilters &&
            selection.mode === 'ids' &&
            selection.ids.length === 0 ? (
            <Button
              label={t('@laraloop.table.clear_filters')}
              isDisabled={busy}
              onClick={() => query.visit({ filters: [] })}
            />
          ) : undefined
        }
      />
    </VStack>
  );
  return (
    <>
      <ResourceLayout
        subheader={
          <>
            <Feedback />
            <ActionError message={actions.error} />
            {!selectionActive(selection) && (
              <TableToolbar
                search={
                  page.tableQuery.config.fields.length > 0 && (
                    <TableFilters
                      advanced={advanced}
                      onAdvancedChange={setAdvanced}
                      disabled={actions.processing}
                      query={page.tableQuery}
                      filters={query.filters}
                      onChange={(filters) => query.visit({ filters })}
                    />
                  )
                }
                viewOptions={
                  page.table && (
                    <TableViewOptions view={view} panelOpen={actions.isPanel} />
                  )
                }
              />
            )}
          </>
        }
        toolbar={
          selectionActive(selection) && (
            <BulkActionsToolbar
              selection={selection}
              actions={page.actions.bulk}
              compact={compact}
              onAction={actions.open}
              onSelectAll={() => changeSelection({ mode: 'all', excluded: [] })}
              onClear={() => changeSelection({ mode: 'ids', ids: [] })}
              disabled={busy || !page.tableQuery.valid}
            />
          )
        }
        content={
          <ResourceTableRegion actions={actions} originUrl={originUrl}>
            {page.table ? (
              <ResourceTable
                panelOpen={actions.isPanel}
                table={page.table}
                emptyState={emptyState}
                view={view}
                onAction={actions.open}
                disabled={busy}
                selection={
                  page.actions.bulk.length
                    ? { value: selection, onChange: changeSelection }
                    : undefined
                }
                effectiveSort={page.tableQuery.effectiveSort}
                onSort={(sort) => query.visit({ sort })}
              />
            ) : (
              emptyState
            )}
          </ResourceTableRegion>
        }
        page={page}
        height="fill"
        footer={
          page.table && (
            <ResourcePagination
              pagination={page.table.pagination}
              compact={compact}
              disabled={busy}
              onPage={(number) => query.visit({ page: number })}
              onPageSize={(perPage) => query.visit({ perPage })}
            />
          )
        }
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
          <HeaderActions
            actions={standalone}
            onAction={actions.open}
            disabled={busy || !page.tableQuery.valid}
            label={t('@laraloop.actions')}
          />
        }
      ></ResourceLayout>
      <ActionSurface actions={actions} originUrl={originUrl} />
    </>
  );
}
