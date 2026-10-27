import { useResourceTable } from './useResourceTable';
import { ResourceTableContent } from './ResourceTableContent';
import { hasRowActions } from '../columnIdentity';
import type { TableView } from '../useTableView';
import type { ReactNode } from 'react';
import type { TableQueryData } from '../../filters/types';
import { ActionList } from '../../actions/ActionList';
import type { ActionData, BulkSelection } from '../../actions/types';
import type { TableData } from '../types';
import type { PageProps } from '../../pages/types';
export function ResourceTable({
  table,
  emptyState,
  view,
  onSort,
  effectiveSort,
  ui,
  selection,
  onSelection,
  onAction,
  disabled,
}: {
  table: TableData;
  emptyState: ReactNode;
  view: TableView;
  effectiveSort: TableQueryData['effectiveSort'];
  onSort: (sort: string) => void;
  ui: PageProps['ui'];
  selection?: BulkSelection;
  onSelection: (value: BulkSelection) => void;
  onAction: (action: ActionData) => void;
  disabled: boolean;
}) {
  const showActions = hasRowActions(table.rows);
  const plugins = useResourceTable({
    rows: table.rows,
    view,
    effectiveSort,
    onSort,
    selection,
    onSelection,
    disabled,
    showActions,
  });
  return (
    <ResourceTableContent
      table={table}
      emptyState={emptyState}
      density={view.density}
      plugins={plugins}
      rowActions={
        showActions
          ? (item) => (
              <ActionList
                actions={item.actions}
                onAction={onAction}
                disabled={disabled}
                moreLabel={ui.moreActions}
                align="end"
              />
            )
          : undefined
      }
    />
  );
}
