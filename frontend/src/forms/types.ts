import type { GridAlign, GridColumns } from '../layouts/types';

export type MultipleOptionsProps = {
  options: { value: string; label: string }[];
};
export type FieldMetadata = { description?: string; labelTooltip?: string };
export type FileDraft =
  { action: 'keep' } | { action: 'remove' } | { action: 'replace'; file: File };
export type CurrentFile = {
  name: string;
  size: number | null;
  downloadUrl: string;
  previewUrl: string | null;
};
export type FileFieldProps = {
  acceptedFileTypes: string[];
  maxSize: number;
  mode: 'input' | 'dropzone';
  currentFile: CurrentFile | null;
};
export type FieldValue =
  string | number | boolean | string[] | FileDraft | null;
export type FieldData<TProps = Record<string, unknown>> = {
  name: string;
  type: string;
  label: string;
  props: TProps & FieldMetadata;
};
export type FormFieldNode = FieldData & { kind: 'field' };
interface FormSection<TNode> {
  kind: 'section';
  key: string;
  label: string;
  description: string | null;
  schema: TNode[];
}
interface FormCard<TNode> {
  kind: 'card';
  label: string | null;
  description: string | null;
  schema: TNode[];
}
interface FormGrid<TNode> {
  kind: 'grid';
  columns: GridColumns;
  align: GridAlign;
  schema: TNode[];
}
type FormLayoutNode = {
  kind: 'form-layout';
  direction: 'vertical' | 'horizontal' | 'horizontal-labels';
  schema: (FormFieldNode | FormLayoutNode)[];
};
export type FormTabContent =
  | FormFieldNode
  | FormCard<FormTabContent>
  | FormSection<FormTabContent>
  | FormGrid<FormTabContent>
  | FormLayoutNode;
export type FormTabNode = {
  kind: 'tab';
  key: string;
  label: string;
  schema: FormTabContent[];
};
export type FormNode =
  FormTabContent | { kind: 'tabs'; key: string; schema: FormTabNode[] };
export type FormData = {
  maxWidth: number | null;
  schema: FormNode[];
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

export type RelationOption = {
  id: string;
  label: string;
  auxiliaryData?: { description: string };
};
export type BelongsToOption = RelationOption;
export type BelongsToManyProps = Omit<BelongsToProps, 'selectedOption'> & {
  selectedOptions: RelationOption[];
};
export type BelongsToProps = {
  isDisabled?: boolean;
  optionsUrl: string;
  selectedOption: BelongsToOption | null;
  placeholder: string;
  minQueryLength: number;
  debounceMs: number;
  maxMenuItems: number;
  hasEntriesOnFocus: boolean;
};

export type ResourceFormDialogData = {
  formKey: string;
  operation: 'create' | 'edit';
  title: string;
  subtitle: string | null;
  form: FormData;
  submit: { method: 'post' | 'patch'; url: string };
};

export type DateFieldProps = {
  presentation?:
    | 'popover'
    | 'bottom-sheet'
    | 'native'
    | 'adaptive-bottom-sheet'
    | 'adaptive-native';
  min?: string | null;
  max?: string | null;
};
export type DateTimeFieldProps = DateFieldProps & {
  hasSeconds: boolean;
  hourFormat: '12h' | '24h';
  timeIncrement: 1 | 5 | 10 | 15 | 30;
  timeOptionInterval?: 5 | 10 | 15 | 30 | 60 | null;
  timezone: string;
};
export type TimeFieldProps = Omit<DateFieldProps, 'presentation'> & {
  presentation?: DateFieldProps['presentation'] | 'text-input';
  hasSeconds: boolean;
  hourFormat: '12h' | '24h';
  increment: number;
};

export type TokenizerFieldProps = MultipleOptionsProps & { hasCreate: boolean };
