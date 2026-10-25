import {
  ACTION_COLUMN_KEY,
  columnIdentity,
  dataColumnKey,
  hasRowActions,
} from './columns';
import type { TableView } from './useTableView';
import {
  Table,
  EmptyState,
  Pagination,
  HStack,
  Icon,
} from '@astryxdesign/core';
import type { TableQueryData } from '../filters/types';
import {
  useTableSortable,
  useTableColumnSettings,
  useTableStickyColumns,
  useTableSelection,
  pixel,
  proportional,
  type TableColumn,
} from '@astryxdesign/core/Table';
import { ActionList } from '../actions/ActionList';
import type { ActionData, BulkSelection } from '../actions/types';
import { isSelected, selectKeys } from '../actions/selection';
import { useRuntime } from '../bootstrap/context';
import type { TableData, RowData } from './types';
import type { PageProps } from '../pages/types';
export function ResourceTable({
  table,
  view,
  onPage,
  onSort,
  effectiveSort,
  ui,
  selection,
  onSelection,
  onAction,
  disabled,
}: {
  table: TableData;
  view: TableView;
  effectiveSort: TableQueryData['effectiveSort'];
  onSort: (sort: string) => void;
  onPage: (page: number) => void;
  ui: PageProps['ui'];
  selection?: BulkSelection;
  onSelection: (value: BulkSelection) => void;
  onAction: (action: ActionData) => void;
  disabled: boolean;
}) {
  const runtime = useRuntime();
  const currentSelection = selection ?? { mode: 'ids' as const, ids: [] };
  const checked = (item: RowData) => isSelected(currentSelection, item.key);
  const selectionPlugin = useTableSelection<RowData>({
    getIsItemSelected: checked,
    getIsAllSelected: () => table.rows.length > 0 && table.rows.every(checked),
    getIsIndeterminate: () =>
      table.rows.some(checked) && !table.rows.every(checked),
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
            table.rows.map((row) => row.key),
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
  const columns: TableColumn<RowData>[] = table.columns.map((column) => ({
    ...columnIdentity(column),
    width: proportional(1, { minWidth: 140 }),
    renderCell: (item) => {
      const Cell = runtime.column(column.type);
      return <Cell column={column} cell={item.cells[column.key]} />;
    },
  }));
  const showActions = hasRowActions(table.rows);
  if (showActions)
    columns.push({
      key: ACTION_COLUMN_KEY,
      header: '',
      width: pixel(210),
      renderCell: (item) => (
        <ActionList
          actions={item.actions}
          onAction={onAction}
          disabled={disabled}
          moreLabel={ui.moreActions}
          align="end"
        />
      ),
    });
  const columnSettings = useTableColumnSettings<RowData>({
    ...view.settings.columnSettingsConfig,
    activeColumnKeys: [
      ...view.settings.activeColumnKeys,
      ...(showActions ? [ACTION_COLUMN_KEY] : []),
    ],
  });
  const sticky = useTableStickyColumns<RowData>(view.edges);
  return (
    <>
      <Table
        density={view.density}
        plugins={{
          columnSettings,
          ...(selection ? { selection: selectionPlugin } : {}),
          sort: {
            ...sortPlugin,
            transformHeaderCell: (props, column, index, columns) => {
              if (
                !column.sortable &&
                effectiveSort?.key != null &&
                dataColumnKey(effectiveSort.key) === column.key
              ) {
                // A trusted default can target a visible column without enabling user sorting.
                return {
                  ...props,
                  htmlProps: {
                    ...props.htmlProps,
                    'aria-sort':
                      effectiveSort.direction === 'asc'
                        ? 'ascending'
                        : 'descending',
                  },
                  content: (
                    <HStack gap={1}>
                      {props.content}
                      <Icon
                        icon={
                          effectiveSort.direction === 'asc'
                            ? 'arrowUp'
                            : 'arrowDown'
                        }
                        size="xsm"
                        color="accent"
                        aria-hidden
                      />
                    </HStack>
                  ),
                };
              }
              return (
                sortPlugin.transformHeaderCell?.(
                  props,
                  column,
                  index,
                  columns,
                ) ?? props
              );
            },
          },
          sticky,
        }}
        data={table.rows}
        columns={columns}
        idKey="key"
        rowCount={table.pagination.total}
        rowIndexStart={
          (table.pagination.page - 1) * table.pagination.perPage + 1
        }
        emptyState={<EmptyState title={ui.empty} />}
      />
      <HStack hAlign="end" paddingBlock={6}>
        {table.pagination.total > table.pagination.perPage && (
          <Pagination
            page={table.pagination.page}
            pageSize={table.pagination.perPage}
            totalItems={table.pagination.total}
            onChange={onPage}
          />
        )}
      </HStack>
    </>
  );
}
