import { useMemo } from 'react';
import { Tokenizer, createStaticSource } from '@astryxdesign/core';
import type { FieldRendererProps, TokenizerFieldProps } from '../types';
import { tokenizerOptions, tokenizerSelection } from './tokenizerItems';

export function TokenizerField({
  field,
  value,
  onChange,
  error,
  disabled,
}: FieldRendererProps<string[], TokenizerFieldProps>) {
  const options = useMemo(
    () => tokenizerOptions(field.props.options),
    [field.props.options],
  );
  const searchSource = useMemo(() => createStaticSource(options), [options]);
  return (
    <Tokenizer
      label={field.label}
      description={field.props.description}
      labelTooltip={field.props.labelTooltip}
      searchSource={searchSource}
      value={tokenizerSelection(value, options)}
      onChange={(items) => onChange(items.map((item) => item.id))}
      hasCreate={field.props.hasCreate}
      isDisabled={disabled}
      status={error ? { type: 'error', message: error } : undefined}
      width="100%"
    />
  );
}
