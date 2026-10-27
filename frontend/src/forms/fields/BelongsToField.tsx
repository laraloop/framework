import { useState } from 'react';
import { Typeahead, TypeaheadItem } from '@astryxdesign/core';
import type {
  BelongsToOption,
  BelongsToProps,
  FieldRendererProps,
} from '../types';
import { useBelongsToOptions } from './useBelongsToOptions';

export function BelongsToField({
  field,
  value,
  onChange,
  error,
  disabled,
}: FieldRendererProps<string | null, BelongsToProps>) {
  const source = useBelongsToOptions(field.props.optionsUrl);
  const [choice, setChoice] = useState<BelongsToOption | null>(null);
  const selected =
    choice?.id === value
      ? choice
      : field.props.selectedOption?.id === value
        ? field.props.selectedOption
        : null;
  return (
    <Typeahead
      label={field.label}
      description={field.props.description}
      labelTooltip={field.props.labelTooltip}
      placeholder={field.props.placeholder}
      minQueryLength={field.props.minQueryLength}
      debounceMs={field.props.debounceMs}
      maxMenuItems={field.props.maxMenuItems}
      hasEntriesOnFocus={field.props.hasEntriesOnFocus}
      searchSource={source}
      value={selected}
      onChange={(item) => {
        setChoice(item);
        onChange(item?.id ?? null);
      }}
      renderItem={(item) => (
        <TypeaheadItem
          item={item}
          description={item.auxiliaryData?.description}
        />
      )}
      isDisabled={disabled || field.props.isDisabled}
      aria-invalid={error ? true : undefined}
      status={error ? { type: 'error', message: error } : undefined}
      width="100%"
    />
  );
}
