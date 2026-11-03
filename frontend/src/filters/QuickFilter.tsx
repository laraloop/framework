import { createElement } from 'react';
import type { PowerSearchFilter } from '@astryxdesign/core/PowerSearch';
import { useRuntime } from '../bootstrap/context';
import { quickOperator, quickValue, replaceField } from './quickFilters';
import type { SerializablePowerSearchConfig } from './types';

export function QuickFilter({
  field,
  filters,
  onChange,
  disabled,
}: {
  field: SerializablePowerSearchConfig['fields'][number];
  filters: readonly PowerSearchFilter[];
  onChange: (filters: readonly PowerSearchFilter[]) => void;
  disabled: boolean;
}) {
  const runtime = useRuntime();
  const operator = quickOperator(field);
  if (!operator) return null;
  const descriptor = operator.value;
  if (
    descriptor.type !== 'enum' &&
    descriptor.type !== 'enum_list' &&
    descriptor.type !== 'custom'
  )
    throw new Error(`Unsupported quick filter default: "${field.key}".`);
  const Component = runtime.filter(
    descriptor.type === 'custom' ? descriptor.renderer : descriptor.type,
    'quick',
  );
  const selected = quickValue(field, filters);
  return createElement(Component, {
    props:
      descriptor.type === 'custom'
        ? descriptor.props
        : { label: field.label, options: descriptor.values },
    placeholder: field.label,
    isDisabled: disabled,
    value: selected?.value ?? null,
    onChange: (next) => {
      let value: PowerSearchFilter['value'] | null = null;
      if (next !== null) {
        if (descriptor.type === 'enum_list' && typeof next !== 'string')
          value = next.length ? { type: 'enum_list', value: next } : null;
        else if (descriptor.type !== 'enum_list' && typeof next === 'string')
          value = { type: descriptor.type, value: next };
        else
          throw new Error(
            `Invalid quick value shape for filter "${field.key}".`,
          );
      }
      onChange(
        replaceField(
          filters,
          field.key,
          value ? { field: field.key, operator: operator.key, value } : null,
        ),
      );
    },
  });
}
