import {
  Table,
  EmptyState,
  Pagination,
  Button,
  HStack,
} from '@astryxdesign/core';
import { proportional, type TableColumn } from '@astryxdesign/core/Table';
import { Link } from '@inertiajs/react';
import { useRuntime } from '../bootstrap/context';
import type { TableData, RowData } from './types';
import type { PageProps } from '../pages/types';
export function ResourceTable({
  table,
  onPage,
  ui,
}: {
  table: TableData;
  onPage: (page: number) => void;
  ui: PageProps['ui'];
}) {
  const runtime = useRuntime();
  const columns: TableColumn<RowData>[] = table.columns.map((column) => ({
    key: column.key,
    header: column.label,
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
