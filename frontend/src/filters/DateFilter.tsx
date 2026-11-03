import { DateInput } from '@astryxdesign/core';
import type { DateInputProps } from '@astryxdesign/core/DateInput';
import type { FilterRendererProps, TemporalFilterProps } from './types';
import { temporalFilterValue } from './temporalFilterValue';

export function DateFilter({
  value,
  onChange,
  isDisabled,
  props,
}: FilterRendererProps<string, TemporalFilterProps>) {
  return (
    <DateInput
      label={props.label}
      isLabelHidden
      value={temporalFilterValue(value, 'date') as DateInputProps['value']}
      onChange={(next) => onChange(JSON.stringify(next ?? null))}
      isDisabled={isDisabled}
      presentation="adaptive-native"
      format="system_date"
      hasClear
      width="100%"
    />
  );
}
