import { BadgeValue } from '../../presentation/BadgeValue';
import type { BadgeContent } from '../../presentation/BadgeValue';
import type { EntryRendererProps } from '../types';
export function BadgeEntryContent({ entry }: EntryRendererProps<BadgeContent>) {
  return <BadgeValue {...entry.content} />;
}
