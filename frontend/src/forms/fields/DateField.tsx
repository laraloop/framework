import { DateInput } from '@astryxdesign/core';
import type { FieldRendererProps } from '../types';
import type { DateInputProps } from '@astryxdesign/core/DateInput';
export function DateField({
  field,
  value,
  onChange,
  error,
  disabled,
}: FieldRendererProps<string | null>) {
  return (
    <DateInput
      label={field.label}
      description={field.props.description}
      labelTooltip={field.props.labelTooltip}
      value={(value as DateInputProps['value']) ?? undefined}
      onChange={(date) => onChange(date ?? null)}
      isDisabled={disabled}
      hasClear
      format="system_date"
      status={error ? { type: 'error', message: error } : undefined}
      width="100%"
    />
  );
}
