import { Selector } from '@astryxdesign/core';
import type { FieldRendererProps } from '../types';
export function SelectField({
  field,
  value,
  onChange,
  error,
  disabled,
}: FieldRendererProps<
  string | null,
  { options: { value: string; label: string }[] }
>) {
  return (
    <Selector
      label={field.label}
      description={field.props.description}
      labelTooltip={field.props.labelTooltip}
      value={value ?? undefined}
      options={field.props.options}
      onChange={onChange}
      isDisabled={disabled}
      status={error ? { type: 'error', message: error } : undefined}
      width="100%"
    />
  );
}
