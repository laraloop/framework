import { CheckboxList, CheckboxListItem } from '@astryxdesign/core';
import type { FieldRendererProps, MultipleOptionsProps } from '../types';

export function CheckboxListField({
  field,
  value,
  onChange,
  error,
  disabled,
}: FieldRendererProps<string[], MultipleOptionsProps>) {
  return (
    <CheckboxList
      label={field.label}
      description={field.props.description}
      value={value}
      onChange={onChange}
      isDisabled={disabled}
      status={error ? { type: 'error', message: error } : undefined}
      aria-invalid={error ? true : undefined}
      tabIndex={-1}
      width="100%"
    >
      {field.props.options.map((option) => (
        <CheckboxListItem
          key={option.value}
          value={option.value}
          label={option.label}
        />
      ))}
    </CheckboxList>
  );
}
