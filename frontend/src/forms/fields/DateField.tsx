import { DateInput } from '@astryxdesign/core';
import type { DateInputProps } from '@astryxdesign/core/DateInput';
import type { FieldRendererProps, DateFieldProps } from '../types';

export function DateField({
  field,
  value,
  onChange,
  error,
  disabled,
}: FieldRendererProps<string | null, DateFieldProps>) {
  return (
    <DateInput
      label={field.label}
      description={field.props.description}
      labelTooltip={field.props.labelTooltip}
      value={(value ?? undefined) as DateInputProps['value']}
      onChange={(next) => onChange(next ?? null)}
      presentation={field.props.presentation}
      min={(field.props.min ?? undefined) as DateInputProps['min']}
      max={(field.props.max ?? undefined) as DateInputProps['max']}
      isDisabled={disabled}
      hasClear
      format="system_date"
      status={error ? { type: 'error', message: error } : undefined}
      width="100%"
    />
  );
}
