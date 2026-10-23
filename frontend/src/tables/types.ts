export type ColumnData<TProps = Record<string, unknown>> = {
  key: string;
  type: string;
  label: string;
  props: TProps;
  sortable: boolean;
};
export type CellProps<TCell = unknown, TProps = Record<string, unknown>> = {
  column: ColumnData<TProps>;
  cell: TCell;
};
export type RowData = {
  key: string;
  cells: Record<string, unknown>;
  links: { view?: string; edit?: string };
};
export type TableData = {
  columns: ColumnData[];
  rows: RowData[];
  pagination: { page: number; perPage: number; total: number };
};
