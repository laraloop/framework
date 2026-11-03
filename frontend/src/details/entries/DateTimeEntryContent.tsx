import type { EntryRendererProps } from '../types';
import { DateValue, type DateContent } from '../../presentation/DateValue';
export function DateTimeEntryContent({
  entry,
}: EntryRendererProps<DateContent>) {
  return <DateValue {...entry.content} />;
}
