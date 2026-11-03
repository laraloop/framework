import { BadgeListValue } from '../../presentation/BadgeListValue';
import type {
  BadgeListContent,
  BadgeListProps,
} from '../../presentation/BadgeListValue';
import type { EntryRendererProps } from '../types';

export function BadgeListEntryContent({
  entry,
}: EntryRendererProps<BadgeListContent, BadgeListProps>) {
  return <BadgeListValue {...entry.content} {...entry.props} />;
}
