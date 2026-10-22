import { Text } from '@astryxdesign/core';
import { usePage } from '@inertiajs/react';
import type { PageProps } from '../pages/types';
export type TextContent = { text: string | null };
export type DateContent = { text: string | null; datetime: string | null };
export type BooleanContent = { value: boolean | null };
export function TextValue({ text }: TextContent) {
  return <Text>{text ?? '—'}</Text>;
}
export function DateValue({ text, datetime }: DateContent) {
  return datetime ? (
    <time dateTime={datetime}>{text ?? '—'}</time>
  ) : (
    <TextValue text={text} />
  );
}
export function BooleanValue({ value }: BooleanContent) {
  const { ui } = usePage<PageProps>().props;
  return <Text>{value === null ? '—' : value ? ui.yes : ui.no}</Text>;
}
