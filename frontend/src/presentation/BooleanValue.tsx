import { Text } from '@astryxdesign/core';
import { usePage } from '@inertiajs/react';
import type { PageProps } from '../pages/types';
export type BooleanContent = { value: boolean | null };
export function BooleanValue({ value }: BooleanContent) {
  const { ui } = usePage<PageProps>().props;
  return <Text>{value === null ? '—' : value ? ui.yes : ui.no}</Text>;
}
