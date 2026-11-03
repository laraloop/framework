import { Selector } from '@astryxdesign/core';
import type { FilterRendererProps, SelectFilterOptions } from './types';
import { selectFilterStyles } from './selectFilterStyles';

export function SelectFilter({
  value,
  onChange,
  isDisabled,
  placeholder,
  props,
}: FilterRendererProps<string, SelectFilterOptions>) {
  return (
    <Selector
      label={props.label}
      placeholder={placeholder}
      isLabelHidden
      size="sm"
      hasClear
      isDisabled={isDisabled}
      options={props.options}
      variant="input"
      controlXstyle={value !== null ? selectFilterStyles.active : undefined}
      value={value}
      onChange={onChange}
    />
  );
}
