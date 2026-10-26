import {
  useTableSelection,
  useTableSortable,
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
  onSelection,
  disabled,
  showActions,
}: {
  rows: RowData[];
  view: TableView;
  effectiveSort: TableQueryData['effectiveSort'];
  onSort: (sort: string) => void;
  selection?: BulkSelection;
  onSelection: (value: BulkSelection) => void;
  disabled: boolean;
  showActions: boolean;
}) {
  const currentSelection = selection ?? { mode: 'ids' as const, ids: [] };
  const checked = (item: RowData) => isSelected(currentSelection, item.key);
  const selectionPlugin = useTableSelection<RowData>({
    hasRowHighlight: false,
    getIsItemSelected: checked,
    getIsAllSelected: () => rows.length > 0 && rows.every(checked),
    getIsIndeterminate: () => rows.some(checked) && !rows.every(checked),
    getIsItemEnabled: () => !disabled,
    getRowLabel: (item) => `#${item.key}`,
    onSelectItem: ({ item, isSelected: selected }) => {
      if (!disabled)
        onSelection(selectKeys(currentSelection, [item.key], selected));
    },
    onSelectAll: ({ isAllSelected }) => {
      if (!disabled)
        onSelection(
          selectKeys(
            currentSelection,
            rows.map((row) => row.key),
            isAllSelected,
          ),
        );
    },
  });
  const sortPlugin = useTableSortable<RowData>({
    sort: effectiveSort?.key
      ? [
          {
            sortKey: effectiveSort.key,
            direction:
              effectiveSort.direction === 'asc' ? 'ascending' : 'descending',
          },
        ]
      : [],
    onSortChange: ([sort]) => {
      if (sort)
        onSort(`${sort.direction === 'descending' ? '-' : ''}${sort.sortKey}`);
    },
    allowUnsortedState: false,
    isMultiSortEnabled: false,
  });
  const columnSettings = useTableColumnSettings<RowData>({
    ...view.settings.columnSettingsConfig,
    activeColumnKeys: [
      ...view.settings.activeColumnKeys,
      ...(showActions ? [ACTION_COLUMN_KEY] : []),
    ],
  });
  const sticky = useTableStickyColumns<RowData>(view.edges);
  return {
    columnSettings,
    ...(selection ? { selection: selectionPlugin } : {}),
    sort: sortPlugin,
    sticky,
  };
}
