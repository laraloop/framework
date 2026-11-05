import { useResourceTableController } from '../../tables/useResourceTableController';
import { ResourceTableEmptyState } from '../../tables/ResourceTableEmptyState';
import { useTranslator } from '@astryxdesign/core/i18n';
import { useAppShellMobile } from '@astryxdesign/core/AppShell';
import { ResourcePagination } from '../../tables/ResourcePagination';
import { ActionButton } from '../../actions/ActionButton';
import { ActionSurface } from '../../actions/ActionSurface';
import { ActionError } from '../../actions/ActionError';
import { Feedback } from '../../notifications/Feedback';
import { ResourceTableRegion } from '../../tables/ResourceTable/ResourceTableRegion';
import { selectionActive } from '../../actions/selection';
import { TableToolbar } from '../../tables/TableToolbar';
import { BulkActionsToolbar } from '../../tables/BulkActionsToolbar';
import { TableViewOptions } from '../../tables/TableViewOptions';
import { HeaderActions } from '../../actions/HeaderActions';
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
  const primary = page.actions.header.find((action) => action.primary);
  const standalone = page.actions.header.filter((action) => !action.primary);
  const {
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
  } = useResourceTableController({
    contextKey: [page.panel.key, page.resource.key],
    listUrl: page.links.index,

    table: page.table,
    tableQuery: page.tableQuery,
  });
  const emptyState = (
    <ResourceTableEmptyState
      table={page.table}
      tableQuery={page.tableQuery}
      selection={selection}
      busy={busy}
      emptyTitle={t('@laraloop.table.empty')}
      emptyDescription={t('@laraloop.table.empty_description')}
      invalidDescription={t('@laraloop.table.invalid_criteria_description')}
      onReset={() => {
        setSelection({ mode: 'ids', ids: [] });
        query.visit({ reset: true });
      }}
      onClearFilters={() => query.visit({ filters: [] })}
    />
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
