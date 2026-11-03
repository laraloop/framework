import type { ActionData } from '../actions/types';
export type ColumnData<TProps = Record<string, unknown>> = {
  key: string;
  type: string;
  label: string;
  props: TProps;
  sortable: boolean;
  width?: number;
  minWidth?: number;
};
export type CellProps<TCell = unknown, TProps = Record<string, unknown>> = {
  column: ColumnData<TProps>;
  cell: TCell;
};
export type RowData = {
  key: string;
  cells: Record<string, unknown>;
  actions: ActionData[];
};
export type TableData = {
  rowAction: string | null;
  columns: ColumnData[];
  rows: RowData[];
  pagination: {
    page: number;
    perPage: number;
    total: number;
    pageSizeOptions: number[];
  };
};
