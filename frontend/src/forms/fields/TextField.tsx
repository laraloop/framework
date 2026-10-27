import { TextInput } from '@astryxdesign/core';
import type { FieldRendererProps } from '../types';
export function TextField({
  field,
  value,
  onChange,
  error,
  disabled,
}: FieldRendererProps<string>) {
  return (
    <TextInput
      label={field.label}
      description={field.props.description}
      labelTooltip={field.props.labelTooltip}
      htmlName={field.name}
      value={value}
      onChange={onChange}
      isDisabled={disabled}
      status={error ? { type: 'error', message: error } : undefined}
      width="100%"
    />
  );
}
