import * as stylex from '@stylexjs/stylex';
import type { ReactNode } from 'react';
import { Table } from '@astryxdesign/core';
import { colorVars, spacingVars } from '@astryxdesign/core/theme/tokens.stylex';
import {
  pixel,
  proportional,
  type TableColumn,
  type TablePlugin,
  type TableDensity,
} from '@astryxdesign/core/Table';
import { ACTION_COLUMN_KEY, columnIdentity } from '../columnIdentity';
import { useRuntime } from '../../bootstrap/context';
import type { TableData, RowData } from '../types';

const styles = stylex.create({
  // Resource tables sit on the page surface; Astryx otherwise assumes a Card.
  surface: {
    // Match the prototype: the scrollport has no inset; only outer cells own it.
    '--container-padding-inline-start': spacingVars['--spacing-4'],
    '--container-padding-inline-end': spacingVars['--spacing-4'],
    '--table-sticky-background': colorVars['--color-background-surface'],
  },
});

export function ResourceTableContent({
  table,
  emptyState,
  plugins,
  density = 'balanced',
  rowActions,
  actionWidth = 210,
}: {
  table: TableData;
  emptyState: ReactNode;
  plugins: Record<string, TablePlugin<RowData>>;
  density?: TableDensity;
  rowActions?: (row: RowData) => ReactNode;
  actionWidth?: number;
}) {
  const runtime = useRuntime();
  const columns: TableColumn<RowData>[] = table.columns.map((column) => ({
    ...columnIdentity(column),
    width: proportional(1, { minWidth: 140 }),
    renderCell: (item) => {
      const Cell = runtime.column(column.type);
      return <Cell column={column} cell={item.cells[column.key]} />;
    },
  }));
  if (!table.rows.length) return emptyState;
  if (rowActions)
    columns.push({
      key: ACTION_COLUMN_KEY,
      header: '',
      width: pixel(actionWidth),
      renderCell: rowActions,
    });
  return (
    <Table
      // Astryx's slot type lists CSS properties, but accepts compiled custom properties too.
      xstyle={styles.surface as stylex.StyleXStyles}
      density={density}
      plugins={plugins}
      data={table.rows}
      columns={columns}
      idKey="key"
      rowCount={table.pagination.total}
      rowIndexStart={(table.pagination.page - 1) * table.pagination.perPage + 1}
    />
  );
}
