import { TimestampValue } from '../../presentation/TimestampValue';
import type {
  TimestampContent,
  TimestampProps,
} from '../../presentation/TimestampValue';
import type { EntryRendererProps } from '../types';
export function TimestampEntryContent({
  entry,
}: EntryRendererProps<TimestampContent, TimestampProps>) {
  return <TimestampValue {...entry.content} {...entry.props} />;
}
