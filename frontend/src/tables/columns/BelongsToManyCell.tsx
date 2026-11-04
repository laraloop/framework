import { RelationListValue } from '../../presentation/RelationListValue';
import type {
  RelationListContent,
  RelationListProps,
} from '../../presentation/RelationListValue';
import type { CellProps } from '../types';
export function BelongsToManyCell({
  column,
  cell,
}: CellProps<RelationListContent, RelationListProps>) {
  return <RelationListValue {...cell} {...column.props} />;
}
