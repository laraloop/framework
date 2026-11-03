import { DateTimeInput } from '@astryxdesign/core';
import type { DateTimeInputProps } from '@astryxdesign/core/DateTimeInput';
import type { FilterRendererProps, TemporalFilterProps } from './types';
import { temporalFilterValue } from './temporalFilterValue';

export function DateTimeFilter({
  value,
  onChange,
  isDisabled,
  props,
}: FilterRendererProps<string, TemporalFilterProps>) {
  return (
    <DateTimeInput
      label={props.label}
      isLabelHidden
      value={
        temporalFilterValue(value, 'date-time') as DateTimeInputProps['value']
      }
      onChange={(next) => onChange(JSON.stringify(next ?? null))}
      isDisabled={isDisabled}
      presentation="adaptive-native"
      hasSeconds
      hasClear
      width="100%"
    />
  );
}
