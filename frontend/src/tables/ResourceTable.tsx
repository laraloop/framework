import {
  Table,
  EmptyState,
  Pagination,
  Button,
  HStack,
  Icon,
} from '@astryxdesign/core';
import type { TableQueryData } from '../filters/types';
import {
  useTableSortable,
  proportional,
  type TableColumn,
} from '@astryxdesign/core/Table';
import { Link } from '@inertiajs/react';
import { useRuntime } from '../bootstrap/context';
import type { TableData, RowData } from './types';
import type { PageProps } from '../pages/types';
export function ResourceTable({
  table,
  onPage,
  onSort,
  effectiveSort,
  ui,
}: {
  table: TableData;
  effectiveSort: TableQueryData['effectiveSort'];
  onSort: (sort: string) => void;
  onPage: (page: number) => void;
  ui: PageProps['ui'];
}) {
  const runtime = useRuntime();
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
    key: column.key,
    header: column.label,
    sortable: column.sortable,
    width: proportional(1, { minWidth: 140 }),
    renderCell: (item) => {
      const Cell = runtime.column(column.type);
      return <Cell column={column} cell={item.cells[column.key]} />;
    },
  }));
  columns.push({
    key: '_links',
    header: '',
    width: proportional(1, { minWidth: 150 }),
    renderCell: (item) => (
      <HStack gap={1}>
        {item.links.view && (
          <Button
            label={ui.view}
            href={item.links.view}
            as={Link}
            variant="ghost"
            size="sm"
          />
        )}
        {item.links.edit && (
          <Button
            label={ui.edit}
            href={item.links.edit}
            as={Link}
            variant="ghost"
            size="sm"
          />
        )}
      </HStack>
    ),
  });
  return (
    <>
      <Table
        plugins={{
          sort: {
            ...sortPlugin,
            transformHeaderCell: (props, column, index, columns) => {
              if (!column.sortable && effectiveSort?.key === column.key) {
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
      <div className="laraloop-pagination">
        {table.pagination.total > table.pagination.perPage && (
          <Pagination
            page={table.pagination.page}
            pageSize={table.pagination.perPage}
            totalItems={table.pagination.total}
            onChange={onPage}
          />
        )}
      </div>
    </>
  );
}
