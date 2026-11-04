import { RelationValue } from '../../presentation/RelationValue';
import type { RelationReadItem } from '../../presentation/RelationValue';
import type { EntryRendererProps } from '../types';
export function BelongsToEntryContent({
  entry,
}: EntryRendererProps<RelationReadItem | null, Record<string, never>>) {
  return <RelationValue item={entry.content} />;
}
