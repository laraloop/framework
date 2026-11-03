import type { ComponentType } from 'react';
import type {
  PowerSearchConfig,
  PowerSearchField,
  PowerSearchFilter,
} from '@astryxdesign/core/PowerSearch';

export type FilterRendererProps<
  TValue = string,
  TProps = Record<string, unknown>,
> = {
  value: TValue | null;
  onChange: (value: TValue | null) => void;
  isDisabled?: boolean;
  placeholder: string;
  props: TProps;
};
export type FilterRegistration<
  TValue = string,
  TProps = Record<string, unknown>,
> = {
  powerSearch?: {
    component: ComponentType<FilterRendererProps<string, TProps>>;
    getString: (value: string, props: TProps) => string;
  };
  quick?: ComponentType<FilterRendererProps<TValue, TProps>>;
};
export type SelectFilterOptions = {
  label: string;
  options: { value: string; label: string }[];
};
export type SerializableFilterValue =
  | { type: 'string' | 'date_range' | 'empty' | 'time' }
  | {
      type: 'integer' | 'float';
      minValue?: number;
      maxValue?: number;
      units?: string;
    }
  | { type: 'enum' | 'enum_list'; values: { value: string; label: string }[] }
  | { type: 'custom'; renderer: string; props: Record<string, unknown> };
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

export type TemporalFilterProps = { label: string; timezone?: string };
