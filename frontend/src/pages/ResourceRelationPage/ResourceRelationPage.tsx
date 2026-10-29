import { useState } from 'react';
import {
  Button,
  EmptyState,
  Layout,
  LayoutHeader,
  LayoutContent,
  LayoutFooter,
  VStack,
  Section,
} from '@astryxdesign/core';
import { useAppShellMobile } from '@astryxdesign/core/AppShell';
import { usePage } from '@inertiajs/react';
import { ActionList } from '../../actions/ActionList';
import { ActionButton } from '../../actions/ActionButton';
import { ActionSurface } from '../../actions/ActionSurface';
import { ActionError } from '../../actions/ActionError';
import { useActions } from '../../actions/useActions';
import { selectionActive, normalizeSelection } from '../../actions/selection';
import type {
  ActionData,
  ActionOrigin,
  BulkSelection,
} from '../../actions/types';
import { ResourceRecordLayout } from '../../layout/ResourceRecordLayout/ResourceRecordLayout';
import { ResourceTable } from '../../tables/ResourceTable/ResourceTable';
import { ResourceTableHeading } from '../../tables/ResourceTableHeading';
import { ResourcePagination } from '../../tables/ResourcePagination';
import { TableToolbar } from '../../tables/TableToolbar';
import { BulkActionsToolbar } from '../../tables/BulkActionsToolbar';
import { TableFilters } from '../../tables/TableFilters';
import { TableViewOptions } from '../../tables/TableViewOptions';
import { useTableView } from '../../tables/useTableView';
import { useTableQuery } from '../../tables/useTableQuery';
import { useTableSelection } from '../../tables/useTableSelection';
import { hasRowActions } from '../../tables/columnIdentity';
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
  const { isMobile: compact } = useAppShellMobile();
  const originUrl = usePage().url;
  const [searchOpen, setSearchOpen] = useState(true);
  const primary = page.relation.actions.find((action) => action.primary);
  const standalone = page.relation.actions.filter((action) => !action.primary);
  const view = useTableView(
    page.table?.columns ?? [],
    hasRowActions(page.table?.rows ?? []),
  );
  const { selection, setSelection } = useTableSelection({
    contextKey: page.contextKey,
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
  const actions = useActions({
    origin,
    selection,
    onSuccess: () => setSelection({ mode: 'ids', ids: [] }),
  });
  const query = useTableQuery({
    url: page.relation.url,
    query: page.tableQuery,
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
  const filtered = page.tableQuery.filters.length > 0;
  const noResults = filtered || (page.table?.pagination.total ?? 0) > 0;
  const listErrors = page.tableQuery.errors
    .filter((error) => error.source !== 'filters')
    .map((error) => error.message)
    .join(' ');
  const empty = (
    <EmptyState
      title={
        !page.table
          ? page.ui.invalidCriteria
          : noResults
            ? page.ui.noResults
            : page.ui.relationEmpty
      }
      description={
        !page.table
          ? listErrors || page.ui.relationInvalidDescription
          : noResults
            ? page.ui.noResultsDescription
            : page.ui.relationEmptyDescription
      }
      actions={
        !page.table ? (
          <Button
            label={page.ui.resetCriteria}
            isDisabled={busy}
            onClick={() => query.visit({ reset: true })}
          />
        ) : filtered && !selectionActive(selection) ? (
          <Button
            label={page.ui.clearFilters}
            isDisabled={busy}
            onClick={() => query.visit({ filters: [] })}
          />
        ) : undefined
      }
    />
  );
  return (
    <>
      <ResourceRecordLayout
        page={page}
        content={(feedback) => (
          <LayoutContent padding={0}>
            <Layout
              height={compact ? 'auto' : 'fill'}
              header={
                <LayoutHeader padding={0}>
                  <VStack gap={0}>
                    <Section padding={4} variant="transparent">
                      <ResourceTableHeading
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
                        ui={page.ui}
                      />
                    ) : (
                      <Section
                        paddingInline={6}
                        paddingBlock={4}
                        variant="transparent"
                      >
                        <VStack gap={2}>
                          <TableToolbar
                            standalone={standalone}
                            onAction={actions.open}
                            compact={compact}
                            disabled={busy || !page.tableQuery.valid}
                            ui={page.ui}
                            open={searchOpen}
                            onOpenChange={setSearchOpen}
                            search={
                              page.tableQuery.config.fields.length > 0 && (
                                <TableFilters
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
                                <TableViewOptions view={view} ui={page.ui} />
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
                <LayoutContent
                  padding={0}
                  isScrollable={!compact}
                  scroll-region=""
                  label={page.relation.label}
                >
                  <Section
                    variant="transparent"
                    paddingInline={6}
                    paddingBlock={0}
                  >
                    {page.table ? (
                      <ResourceTable
                        table={page.table}
                        emptyState={empty}
                        view={view}
                        ui={page.ui}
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
                  </Section>
                </LayoutContent>
              }
              footer={
                page.table && (
                  <LayoutFooter hasDivider>
                    <ResourcePagination
                      pagination={page.table.pagination}
                      compact={compact}
                      disabled={busy}
                      label={page.ui.pageSize}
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
      <ActionSurface actions={actions} ui={page.ui} originUrl={originUrl} />
    </>
  );
}
