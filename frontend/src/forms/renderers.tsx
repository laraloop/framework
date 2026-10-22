import {
  TextInput,
  Selector,
  DateInput,
  CheckboxInput,
} from '@astryxdesign/core';
import type { DateInputProps } from '@astryxdesign/core/DateInput';
import type { FieldRendererProps } from './types';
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
      htmlName={field.name}
      value={value}
      onChange={onChange}
      isDisabled={disabled}
      status={error ? { type: 'error', message: error } : undefined}
      width="100%"
    />
  );
}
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
      value={value ?? undefined}
      options={field.props.options}
      onChange={onChange}
      isDisabled={disabled}
      status={error ? { type: 'error', message: error } : undefined}
      width="100%"
    />
  );
}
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
      htmlName={field.name}
      value={value}
      onChange={onChange}
      isDisabled={disabled}
      status={error ? { type: 'error', message: error } : undefined}
    />
  );
}
