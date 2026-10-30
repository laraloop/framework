import { useTranslator } from '@astryxdesign/core/i18n';
import { useRowAction } from './useRowAction';
import { useResourceTable } from './useResourceTable';
import { ResourceTableContent } from './ResourceTableContent';
import { hasRowActions } from '../columnIdentity';
import type { TableView } from '../useTableView';
import type { ReactNode } from 'react';
import type { TableQueryData } from '../../filters/types';
import { RowActions } from '../RowActions';
import { useAppShellMobile } from '@astryxdesign/core/AppShell';
import type { ActionData, BulkSelection } from '../../actions/types';
import type { TableData } from '../types';
export function ResourceTable({
  table,
  emptyState,
  view,
  onSort,
  effectiveSort,
  selection,
  onAction,
  disabled,
  panelOpen = false,
}: {
  table: TableData;
  emptyState: ReactNode;
  view: TableView;
  effectiveSort: TableQueryData['effectiveSort'];
  onSort: (sort: string) => void;
  selection?: {
    value: BulkSelection;
    onChange: (value: BulkSelection) => void;
  };
  onAction?: (action: ActionData) => void;
  disabled: boolean;
  panelOpen?: boolean;
}) {
  const t = useTranslator();
  const { isMobile } = useAppShellMobile();
  const rowAction = useRowAction(table.rowAction, disabled, onAction);
  const showActions = hasRowActions(table.rows);
  const plugins = useResourceTable({
    rows: table.rows,
    view,
    effectiveSort,
    onSort,
    selection,
    disabled,
    showActions,
    panelOpen,
  });
  return (
    <ResourceTableContent
      table={table}
      actionWidth={isMobile ? 56 : 210}
      emptyState={emptyState}
      density={view.density}
      plugins={{ ...plugins, rowAction }}
      rowActions={
        showActions
          ? (item) => (
              <RowActions
                actions={item.actions}
                onAction={onAction}
                disabled={disabled}
                moreLabel={t('@laraloop.more_actions')}
              />
            )
          : undefined
      }
    />
  );
}
