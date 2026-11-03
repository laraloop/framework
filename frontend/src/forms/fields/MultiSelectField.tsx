import { MultiSelector } from '@astryxdesign/core';
import type { FieldRendererProps, MultipleOptionsProps } from '../types';

export function MultiSelectField({
  field,
  value,
  onChange,
  error,
  disabled,
}: FieldRendererProps<string[], MultipleOptionsProps>) {
  return (
    <MultiSelector
      label={field.label}
      description={field.props.description}
      labelTooltip={field.props.labelTooltip}
      options={field.props.options}
      value={value}
      onChange={onChange}
      isDisabled={disabled}
      status={error ? { type: 'error', message: error } : undefined}
      width="100%"
    />
  );
}
