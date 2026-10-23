import { useState } from 'react';
import { Button, EmptyState, VStack } from '@astryxdesign/core';
import { Link, router } from '@inertiajs/react';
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

export function ResourceIndex(
  page: PageProps & { table: TableData | null; tableQuery: TableQueryData },
) {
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
  const visit = (change: TableQueryChange) => {
    const parameters = tableQueryParameters(current, change);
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
    });
  };
  return (
    <AppShell
      page={page}
      title={page.resource.label}
      actions={
        page.links.create && (
          <Button label={page.ui.create} href={page.links.create} as={Link} />
        )
      }
    >
      <VStack gap={4}>
        <TableFilters
          query={page.tableQuery}
          filters={current.filters}
          onChange={(filters) => visit({ filters })}
        />
        {page.table ? (
          <ResourceTable
            table={page.table}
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
      </VStack>
    </AppShell>
  );
}
