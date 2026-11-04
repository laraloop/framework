import { FileValue } from '../../presentation/FileValue';
import type { FileContent } from '../../presentation/FileValue';
import type { EntryRendererProps } from '../types';
export function FileEntryContent({ entry }: EntryRendererProps<FileContent>) {
  return <FileValue file={entry.content} />;
}
