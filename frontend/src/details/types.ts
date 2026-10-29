import type { GridAlign, GridColumns } from '../layouts/types';

export type EntryData<TContent = unknown, TProps = Record<string, unknown>> = {
  key: string;
  type: string;
  label: string;
  props: TProps;
  content: TContent;
};
export type DetailNode =
  | ({ kind: 'entry' } & EntryData)
  | {
      kind: 'section';
      key: string;
      label: string;
      description: string | null;
      schema: DetailNode[];
    }
  | {
      kind: 'card';
      label: string | null;
      description: string | null;
      schema: DetailNode[];
    }
  | {
      kind: 'grid';
      columns: GridColumns;
      align?: GridAlign;
      schema: DetailNode[];
    };
export type DetailData = { schema: DetailNode[] };
export type EntryRendererProps<
  TContent = unknown,
  TProps = Record<string, unknown>,
> = { entry: EntryData<TContent, TProps> };

export type ResourceDetailDialogData = { title: string; detail: DetailData };
