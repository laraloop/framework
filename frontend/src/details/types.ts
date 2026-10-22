export type EntryData<TContent = unknown, TProps = Record<string, unknown>> = {
  key: string;
  type: string;
  label: string;
  props: TProps;
  content: TContent;
};
export type DetailData = { entries: EntryData[] };
export type EntryRendererProps<
  TContent = unknown,
  TProps = Record<string, unknown>,
> = { entry: EntryData<TContent, TProps> };
