import { RelationListValue } from '../../presentation/RelationListValue';
import type {
  RelationListContent,
  RelationListProps,
} from '../../presentation/RelationListValue';
import type { EntryRendererProps } from '../types';
export function BelongsToManyEntryContent({
  entry,
}: EntryRendererProps<RelationListContent, RelationListProps>) {
  return <RelationListValue {...entry.content} {...entry.props} />;
}
