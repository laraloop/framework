import { TimeInput } from '@astryxdesign/core';
import type { TimeInputProps } from '@astryxdesign/core/TimeInput';
import type { FieldRendererProps, TimeFieldProps } from '../types';

export function TimeField({
  field,
  value,
  onChange,
  error,
  disabled,
}: FieldRendererProps<string | null, TimeFieldProps>) {
  return (
    <TimeInput
      label={field.label}
      description={field.props.description}
      labelTooltip={field.props.labelTooltip}
      value={(value ?? undefined) as TimeInputProps['value']}
      onChange={(next) => onChange(next ?? null)}
      presentation={field.props.presentation}
      min={(field.props.min ?? undefined) as TimeInputProps['min']}
      max={(field.props.max ?? undefined) as TimeInputProps['max']}
      hasSeconds={field.props.hasSeconds}
      hourFormat={field.props.hourFormat}
      increment={field.props.increment}
      isDisabled={disabled}
      hasClear
      status={error ? { type: 'error', message: error } : undefined}
      width="100%"
    />
  );
}
