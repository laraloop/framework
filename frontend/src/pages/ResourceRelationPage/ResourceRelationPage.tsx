import { Button, EmptyState } from '@astryxdesign/core';
import { useAppShellMobile } from '@astryxdesign/core/AppShell';
import { ResourceRecordLayout } from '../../layout/ResourceRecordLayout/ResourceRecordLayout';
import { RelationTable } from '../../tables/RelationTable';
import { ResourcePagination } from '../../tables/ResourcePagination';
import { useRelationQuery } from './useRelationQuery';
import type { TableData } from '../../tables/types';
import type { RelationQueryData } from './types';
import type { RecordPageProps } from '../types';
type Props = RecordPageProps & {
  relation: { key: string; label: string; resourceKey: string; url: string };
  table: TableData | null;
  tableQuery: RelationQueryData;
};
export function ResourceRelationPage(page: Props) {
  return (
    <RelationInstance
      key={`${page.panel.key}|${page.resource.key}|${page.recordKey}|${page.relation.key}`}
      {...page}
    />
  );
}
function RelationInstance(page: Props) {
  const { isMobile } = useAppShellMobile();
  const query = useRelationQuery(page.relation.url, page.tableQuery);
  const empty = (
    <EmptyState
      title={page.table ? page.ui.relationEmpty : page.ui.invalidCriteria}
      description={
        page.table
          ? page.ui.relationEmptyDescription
          : page.tableQuery.errors.map((error) => error.message).join(' ') ||
            page.ui.relationInvalidDescription
      }
      actions={
        !page.table ? (
          <Button
            label={page.ui.resetCriteria}
            isDisabled={query.navigating}
            onClick={() => query.visit({ reset: true })}
          />
        ) : undefined
      }
    />
  );
  return (
    <ResourceRecordLayout
      page={page}
      footer={
        page.table && (
          <ResourcePagination
            pagination={page.table.pagination}
            compact={isMobile}
            disabled={query.navigating}
            label={page.ui.pageSize}
            onPage={(number) => query.visit({ page: number })}
            onPageSize={(perPage) => query.visit({ perPage })}
          />
        )
      }
    >
      {page.table ? (
        <RelationTable
          table={page.table}
          emptyState={empty}
          effectiveSort={page.tableQuery.effectiveSort}
          onSort={(sort) => query.visit({ sort })}
        />
      ) : (
        empty
      )}
    </ResourceRecordLayout>
  );
}
