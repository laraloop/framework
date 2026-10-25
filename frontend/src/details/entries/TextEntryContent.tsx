import type { EntryRendererProps } from '../types';
import { TextValue, type TextContent } from '../../presentation/TextValue';
export function TextEntryContent({ entry }: EntryRendererProps<TextContent>) {
  return <TextValue {...entry.content} />;
}
