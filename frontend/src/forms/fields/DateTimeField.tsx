import { DateTimeInput } from '@astryxdesign/core';
import type { DateTimeInputProps } from '@astryxdesign/core/DateTimeInput';
import type { FieldRendererProps, DateTimeFieldProps } from '../types';

export function DateTimeField({
  field,
  value,
  onChange,
  error,
  disabled,
}: FieldRendererProps<string | null, DateTimeFieldProps>) {
  return (
    <DateTimeInput
      label={field.label}
      description={field.props.description}
      labelTooltip={field.props.labelTooltip}
      value={(value ?? undefined) as DateTimeInputProps['value']}
      onChange={(next) => onChange(next ?? null)}
      presentation={field.props.presentation}
      min={(field.props.min ?? undefined) as DateTimeInputProps['min']}
      max={(field.props.max ?? undefined) as DateTimeInputProps['max']}
      hasSeconds={field.props.hasSeconds}
      hourFormat={field.props.hourFormat}
      timeIncrement={field.props.timeIncrement}
      timeOptionInterval={field.props.timeOptionInterval ?? undefined}
      isDisabled={disabled}
      hasClear
      status={error ? { type: 'error', message: error } : undefined}
      width="100%"
    />
  );
}
