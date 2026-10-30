import { useTableSort } from './useTableSort';
import {
  useTableSelection,
  useTableColumnSettings,
  useTableStickyColumns,
} from '@astryxdesign/core/Table';
import { ACTION_COLUMN_KEY } from '../columnIdentity';
import { isSelected, selectKeys } from '../../actions/selection';
import type { BulkSelection } from '../../actions/types';
import type { RowData } from '../types';
import type { TableView } from '../useTableView';
import type { TableQueryData } from '../../filters/types';

export function useResourceTable({
  rows,
  view,
  effectiveSort,
  onSort,
  selection,
  disabled,
  showActions,
  panelOpen,
}: {
  rows: RowData[];
  view: TableView;
  effectiveSort: TableQueryData['effectiveSort'];
  onSort: (sort: string) => void;
  selection?: {
    value: BulkSelection;
    onChange: (value: BulkSelection) => void;
  };
  disabled: boolean;
  showActions: boolean;
  panelOpen: boolean;
}) {
  const checked = (item: RowData) =>
    selection ? isSelected(selection.value, item.key) : false;
  const selectionPlugin = useTableSelection<RowData>({
    hasRowHighlight: false,
    getIsItemSelected: checked,
    getIsAllSelected: () => rows.length > 0 && rows.every(checked),
    getIsIndeterminate: () => rows.some(checked) && !rows.every(checked),
    getIsItemEnabled: () => !disabled,
    getRowLabel: (item) => `#${item.key}`,
    onSelectItem: ({ item, isSelected: selected }) => {
      if (!disabled && selection)
        selection.onChange(selectKeys(selection.value, [item.key], selected));
    },
    onSelectAll: ({ isAllSelected }) => {
      if (!disabled && selection)
        selection.onChange(
          selectKeys(
            selection.value,
            rows.map((row) => row.key),
            isAllSelected,
          ),
        );
    },
  });
  const sortPlugin = useTableSort(effectiveSort, onSort);
  const columnSettings = useTableColumnSettings<RowData>({
    ...view.settings.columnSettingsConfig,
    activeColumnKeys: [
      ...view.settings.activeColumnKeys,
      ...(showActions ? [ACTION_COLUMN_KEY] : []),
    ],
  });
  const sticky = useTableStickyColumns<RowData>({
    ...view.edges,
    endKeys: panelOpen ? [] : view.edges.endKeys,
  });
  return {
    columnSettings,
    ...(selection ? { selection: selectionPlugin } : {}),
    sort: sortPlugin,
    sticky,
  };
}
