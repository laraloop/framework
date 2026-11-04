import type { SearchableItem } from '@astryxdesign/core';
import type { MultipleOptionsProps } from '../types';

export function tokenizerOptions(
  options: MultipleOptionsProps['options'],
): SearchableItem[] {
  return options.map(({ value, label }) => ({ id: value, label }));
}

export function tokenizerSelection(
  values: string[],
  options: SearchableItem[],
): SearchableItem[] {
  return values.map(
    (id) => options.find((option) => option.id === id) ?? { id, label: id },
  );
}
