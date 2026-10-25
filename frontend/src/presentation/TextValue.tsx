import { Text } from '@astryxdesign/core';
export type TextContent = { text: string | null };
export function TextValue({ text }: TextContent) {
  return <Text>{text ?? '—'}</Text>;
}
