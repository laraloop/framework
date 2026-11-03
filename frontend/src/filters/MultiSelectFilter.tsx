import { MultiSelector } from '@astryxdesign/core';
import type { FilterRendererProps, SelectFilterOptions } from './types';
import { selectFilterStyles } from './selectFilterStyles';

export function MultiSelectFilter({
  value,
  onChange,
  isDisabled,
  placeholder,
  props,
}: FilterRendererProps<readonly string[], SelectFilterOptions>) {
  return (
    <MultiSelector
      label={props.label}
      placeholder={placeholder}
      isLabelHidden
      size="sm"
      hasClear
      isDisabled={isDisabled}
      options={props.options}
      variant="input"
      controlXstyle={value?.length ? selectFilterStyles.active : undefined}
      value={value ? [...value] : []}
      triggerDisplay="labels"
      formatValue={(items) =>
        items.length > 1
          ? `${items[0].label}, +${items.length - 1}`
          : (items[0]?.label ?? props.label)
      }
      onChange={(next) => onChange(next.length ? next : null)}
    />
  );
}
