import { TextArea } from '@astryxdesign/core';
import type { FieldRendererProps } from '@laraloop/core';
export function ParagraphTitle({
  field,
  value,
  onChange,
  error,
  disabled,
}: FieldRendererProps<string>) {
  return (
    <TextArea
      label={field.label}
      htmlName={field.name}
      description={field.props.description}
      labelTooltip={field.props.labelTooltip}
      value={value}
      onChange={onChange}
      isDisabled={disabled}
      status={error ? { type: 'error', message: error } : undefined}
      width="100%"
    />
  );
}
