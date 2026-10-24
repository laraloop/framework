import type { EntryRendererProps } from './types';
import {
  TextValue,
  DateValue,
  BooleanValue,
  type TextContent,
  type DateContent,
  type BooleanContent,
} from '../presentation/values';
export function TextEntryContent({ entry }: EntryRendererProps<TextContent>) {
  return <TextValue {...entry.content} />;
}
export function DateEntryContent({ entry }: EntryRendererProps<DateContent>) {
  return <DateValue {...entry.content} />;
}
export function BooleanEntryContent({
  entry,
}: EntryRendererProps<BooleanContent>) {
  return <BooleanValue {...entry.content} />;
}
