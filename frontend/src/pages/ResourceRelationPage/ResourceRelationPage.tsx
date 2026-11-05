import { useResourceTableController } from '../../tables/useResourceTableController';
import { ResourceTableEmptyState } from '../../tables/ResourceTableEmptyState';
import { useTranslator } from '@astryxdesign/core/i18n';
import { ResourceTableRegion } from '../../tables/ResourceTable/ResourceTableRegion';
import {
  Layout,
  LayoutHeader,
  LayoutContent,
  LayoutFooter,
  VStack,
  Section,
} from '@astryxdesign/core';
import { useAppShellMobile } from '@astryxdesign/core/AppShell';
import { usePage } from '@inertiajs/react';
import { HeaderActions } from '../../actions/HeaderActions';
import { ActionButton } from '../../actions/ActionButton';
import { ActionSurface } from '../../actions/ActionSurface';
import { ActionError } from '../../actions/ActionError';
import { selectionActive } from '../../actions/selection';
import type { ActionData } from '../../actions/types';
import { ResourceRecordLayout } from '../../layout/ResourceRecordLayout/ResourceRecordLayout';
import { ResourceTable } from '../../tables/ResourceTable/ResourceTable';
import { ResourceHeading } from '../../layout/ResourceHeading';
import { ResourcePagination } from '../../tables/ResourcePagination';
import { TableToolbar } from '../../tables/TableToolbar';
import { BulkActionsToolbar } from '../../tables/BulkActionsToolbar';
import { TableFilters } from '../../tables/TableFilters';
import { TableViewOptions } from '../../tables/TableViewOptions';
import type { TableData } from '../../tables/types';
import type { TableQueryData } from '../../filters/types';
import type { RecordPageProps } from '../types';
type Props = RecordPageProps & {
  relation: {
    key: string;
    label: string;
    resourceKey: string;
    url: string;
    actions: ActionData[];
    bulkActions: ActionData[];
  };
  table: TableData | null;
  tableQuery: TableQueryData;
};
export function ResourceRelationPage(page: Props) {
  const context = [
    page.panel.key,
    page.resource.key,
    page.recordKey,
    page.relation.key,
    page.relation.resourceKey,
  ];
  return (
    <RelationInstance
      key={JSON.stringify(context)}
      contextKey={context}
      {...page}
    />
  );
}
function RelationInstance(page: Props & { contextKey: string[] }) {
  const t = useTranslator();
  const { isMobile: compact } = useAppShellMobile();
  const returnUrl = usePage().url;
  const primary = page.relation.actions.find((action) => action.primary);
  const standalone = page.relation.actions.filter((action) => !action.primary);
  const {
    advanced,
    setAdvanced,
    view,
    selection,
    actions,
    query,
    busy,
    changeSelection,
    originUrl,
  } = useResourceTableController({
    contextKey: page.contextKey,
    listUrl: page.relation.url,
    originUrl: returnUrl,
    table: page.table,
    tableQuery: page.tableQuery,
  });
  const empty = (
    <ResourceTableEmptyState
      table={page.table}
      tableQuery={page.tableQuery}
      selection={selection}
      busy={busy}
      emptyTitle={t('@laraloop.relation.empty')}
      emptyDescription={t('@laraloop.relation.empty_description')}
      invalidDescription={t('@laraloop.relation.invalid_description')}
      onReset={() => query.visit({ reset: true })}
      onClearFilters={() => query.visit({ filters: [] })}
    />
  );
  return (
    <>
      <ResourceRecordLayout
        page={page}
        content={(feedback) => (
          <LayoutContent padding={0}>
            <Layout
              height="fill"
              header={
                <LayoutHeader padding={0}>
                  <VStack gap={0}>
                    <Section padding={4} variant="transparent">
                      <ResourceHeading
                        level={2}
                        title={page.relation.label}
                        actionsLabel={page.relation.label}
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
                      />
                    </Section>
                    {feedback}
                    <ActionError message={actions.error} />
                    {selectionActive(selection) ? (
                      <BulkActionsToolbar
                        selection={selection}
                        actions={page.relation.bulkActions}
                        compact={compact}
                        onAction={actions.open}
                        onSelectAll={() =>
                          changeSelection({ mode: 'all', excluded: [] })
                        }
                        onClear={() =>
                          changeSelection({ mode: 'ids', ids: [] })
                        }
                        disabled={busy || !page.tableQuery.valid}
                      />
                    ) : (
                      <Section
                        paddingInline={4}
                        paddingBlock={4}
                        variant="transparent"
                      >
                        <VStack gap={2}>
                          <TableToolbar
                            search={
                              page.tableQuery.config.fields.length > 0 && (
                                <TableFilters
                                  advanced={advanced}
                                  onAdvancedChange={setAdvanced}
                                  disabled={actions.processing}
                                  query={page.tableQuery}
                                  filters={query.filters}
                                  onChange={(filters) =>
                                    query.visit({ filters })
                                  }
                                />
                              )
                            }
                            viewOptions={
                              page.table && (
                                <TableViewOptions
                                  view={view}
                                  panelOpen={actions.isPanel}
                                />
                              )
                            }
                          />
                        </VStack>
                      </Section>
                    )}
                  </VStack>
                </LayoutHeader>
              }
              content={
                <ResourceTableRegion actions={actions} originUrl={originUrl}>
                  {' '}
                  {page.table ? (
                    <ResourceTable
                      panelOpen={actions.isPanel}
                      table={page.table}
                      emptyState={empty}
                      view={view}
                      disabled={busy}
                      selection={
                        page.relation.bulkActions.length
                          ? { value: selection, onChange: changeSelection }
                          : undefined
                      }
                      onAction={actions.open}
                      effectiveSort={page.tableQuery.effectiveSort}
                      onSort={(sort) => query.visit({ sort })}
                    />
                  ) : (
                    empty
                  )}
                </ResourceTableRegion>
              }
              footer={
                page.table && (
                  <LayoutFooter hasDivider padding={4}>
                    <ResourcePagination
                      pagination={page.table.pagination}
                      compact={compact}
                      disabled={busy}
                      onPage={(number) => query.visit({ page: number })}
                      onPageSize={(perPage) => query.visit({ perPage })}
                    />
                  </LayoutFooter>
                )
              }
            />
          </LayoutContent>
        )}
      />
      <ActionSurface actions={actions} originUrl={originUrl} />
    </>
  );
}
