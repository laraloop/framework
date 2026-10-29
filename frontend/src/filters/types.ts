import type { ComponentProps, ComponentType } from 'react';
import type {
  CustomOperatorValue,
  PowerSearchConfig,
  PowerSearchField,
  PowerSearchFilter,
} from '@astryxdesign/core/PowerSearch';

export type FilterEditorProps<TProps = Record<string, unknown>> =
  ComponentProps<CustomOperatorValue['Editor']> & { props: TProps };
export type FilterRegistration<TProps = Record<string, unknown>> = {
  Editor: ComponentType<FilterEditorProps<TProps>>;
  getString: (value: string, props: TProps) => string;
};
export type SerializableFilterValue =
  | { type: 'string' | 'date_range' | 'empty' }
  | { type: 'enum' | 'enum_list'; values: { value: string; label: string }[] }
  | { type: 'custom'; editor: string; props: Record<string, unknown> };
export type SerializablePowerSearchConfig = Pick<
  PowerSearchConfig,
  'name' | 'contentSearchFieldKey'
> & {
  fields: (Pick<PowerSearchField, 'key' | 'label' | 'defaultOperator'> & {
    quickFilter: boolean;
    operators: { key: string; label: string; value: SerializableFilterValue }[];
  })[];
};
export type TableQueryError = {
  source: 'filters' | 'sort' | 'page' | 'per_page';
  condition: number | null;
  message: string;
};
export type TableQueryData = {
  config: SerializablePowerSearchConfig;
  filters: PowerSearchFilter[];
  requestedSort: string | null;
  requestedPerPage: number | null;
  effectiveSort: { key: string | null; direction: 'asc' | 'desc' } | null;
  valid: boolean;
  errors: TableQueryError[];
};
