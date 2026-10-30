import type { EntryRendererProps } from '../types';
import { TextValue, type TextContent } from '../../presentation/TextValue';
export function NumberEntryContent({ entry }: EntryRendererProps<TextContent>) {
  return <TextValue {...entry.content} />;
}
