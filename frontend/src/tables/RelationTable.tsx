import type { ReactNode } from 'react';
import { HStack, Icon, IconButton } from '@astryxdesign/core';
import { Link } from '@inertiajs/react';
import { ResourceTableContent } from './ResourceTable/ResourceTableContent';
import { useTableSort } from './ResourceTable/useTableSort';
import { hasRowActions } from './columnIdentity';
import type { TableData } from './types';
import type { TableQueryData } from '../filters/types';

export function RelationTable({
  table,
  emptyState,
  effectiveSort,
  onSort,
}: {
  table: TableData;
  emptyState: ReactNode;
  effectiveSort: TableQueryData['effectiveSort'];
  onSort: (sort: string) => void;
}) {
  const sort = useTableSort(effectiveSort, onSort);
  return (
    <ResourceTableContent
      table={table}
      emptyState={emptyState}
      plugins={{ sort }}
      actionWidth={64}
      rowActions={
        hasRowActions(table.rows)
          ? (row) => (
              <HStack hAlign="end">
                {row.actions.map(
                  (action) =>
                    action.behavior.kind === 'link' && (
                      <IconButton
                        key={action.key}
                        label={action.label}
                        tooltip={action.label}
                        icon={<Icon icon={action.icon ?? 'laraloop:view'} />}
                        as={Link}
                        href={action.behavior.url}
                        size="sm"
                        variant="ghost"
                      />
                    ),
                )}
              </HStack>
            )
          : undefined
      }
    />
  );
}
