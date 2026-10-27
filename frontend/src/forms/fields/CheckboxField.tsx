import { CheckboxInput } from '@astryxdesign/core';
import type { FieldRendererProps } from '../types';
export function CheckboxField({
  field,
  value,
  onChange,
  error,
  disabled,
}: FieldRendererProps<boolean>) {
  return (
    <CheckboxInput
      label={field.label}
      description={field.props.description}
      htmlName={field.name}
      value={value}
      onChange={onChange}
      isDisabled={disabled}
      status={error ? { type: 'error', message: error } : undefined}
    />
  );
}
