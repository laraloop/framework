import { useOverlayPresentation } from '../../layout/useOverlayPresentation';
import { useMemo, useState } from 'react';
import { Tokenizer, TypeaheadItem } from '@astryxdesign/core';
import type {
  BelongsToManyProps,
  FieldRendererProps,
  RelationOption,
} from '../types';
import { useRelationOptions } from './useRelationOptions';
import { relationSelection } from './relationSelection';

export function BelongsToManyField({
  field,
  value,
  onChange,
  error,
  disabled,
}: FieldRendererProps<string[], BelongsToManyProps>) {
  const isSheet = useOverlayPresentation() === 'bottom-sheet';
  const source = useRelationOptions(field.props.optionsUrl);
  const [choices, setChoices] = useState<RelationOption[]>([]);
  const selected = useMemo(
    () => relationSelection(value, field.props.selectedOptions, choices),
    [value, field.props.selectedOptions, choices],
  );
  return (
    <Tokenizer
      label={field.label}
      description={field.props.description}
      labelTooltip={field.props.labelTooltip}
      placeholder={field.props.placeholder}
      minQueryLength={field.props.minQueryLength}
      debounceMs={field.props.debounceMs}
      maxMenuItems={field.props.maxMenuItems}
      hasEntriesOnFocus={isSheet ? undefined : field.props.hasEntriesOnFocus}
      searchSource={source}
      value={selected}
      onChange={(items) => {
        setChoices((previous) => [
          ...new Map(
            [...previous, ...items].map((item) => [item.id, item]),
          ).values(),
        ]);
        onChange(items.map((item) => item.id));
      }}
      renderItem={
        isSheet
          ? undefined
          : (item) => (
              <TypeaheadItem
                item={item}
                description={item.auxiliaryData?.description}
              />
            )
      }
      hasCreate={false}
      isDisabled={disabled || field.props.isDisabled}
      status={error ? { type: 'error', message: error } : undefined}
      width="100%"
    />
  );
}
