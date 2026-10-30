import { NumberInput } from '@astryxdesign/core';
import type { FieldRendererProps } from '../types';
export function NumberField({
  field,
  value,
  onChange,
  error,
  disabled,
}: FieldRendererProps<
  number | null,
  {
    isIntegerOnly: boolean;
    min: number | null;
    max: number | null;
    step: number;
  }
>) {
  return (
    <NumberInput
      label={field.label}
      description={field.props.description}
      labelTooltip={field.props.labelTooltip}
      htmlName={field.name}
      hasClear
      isIntegerOnly={field.props.isIntegerOnly}
      min={field.props.min ?? undefined}
      max={field.props.max ?? undefined}
      step={field.props.step}
      value={value}
      onChange={onChange}
      isDisabled={disabled}
      status={error ? { type: 'error', message: error } : undefined}
      width="100%"
    />
  );
}
