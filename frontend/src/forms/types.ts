export type FieldValue = string | boolean | null;
export type FieldData<TProps = Record<string, unknown>> = {
  name: string;
  type: string;
  label: string;
  props: TProps;
};
export type FormData = {
  fields: FieldData[];
  values: Record<string, FieldValue>;
};
export type FieldRendererProps<
  TValue = FieldValue,
  TProps = Record<string, unknown>,
> = {
  field: FieldData<TProps>;
  value: TValue;
  onChange: (value: TValue) => void;
  error?: string;
  disabled: boolean;
};
