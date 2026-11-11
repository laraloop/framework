import { TextArea } from '@astryxdesign/core';
import type { FieldRendererProps } from '@laraloop/core';
export function ParagraphField({
  field,
  value,
  onChange,
  error,
  disabled,
}: FieldRendererProps<string, { rows: number }>) {
  return (
    <TextArea
      label={field.label}
      description={field.props.description}
      labelTooltip={field.props.labelTooltip}
      htmlName={field.name}
      rows={field.props.rows}
      value={value}
      onChange={onChange}
      isDisabled={disabled}
      status={error ? { type: 'error', message: error } : undefined}
      width="100%"
    />
  );
}
