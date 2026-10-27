import type { ReactNode } from 'react';
import { ActionList } from '../actions/ActionList';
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
  moreLabel,
  disabled,
}: {
  table: TableData;
  moreLabel: string;
  disabled: boolean;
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
      rowActions={
        hasRowActions(table.rows)
          ? (row) => (
              <ActionList
                actions={row.actions}
                onAction={() => {}}
                moreLabel={moreLabel}
                align="end"
                disabled={disabled}
              />
            )
          : undefined
      }
    />
  );
}
