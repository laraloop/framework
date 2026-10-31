import { TextInput } from '@astryxdesign/core';
import type { FieldRendererProps } from '../types';
export function PasswordField({
  field,
  value,
  onChange,
  error,
  disabled,
}: FieldRendererProps<
  string,
  { autocomplete: 'current-password' | 'new-password' }
>) {
  return (
    <TextInput
      type="password"
      autoComplete={field.props.autocomplete}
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
