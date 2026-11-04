import { RelationValue } from '../../presentation/RelationValue';
import type { RelationReadItem } from '../../presentation/RelationValue';
import type { CellProps } from '../types';
export function BelongsToCell({
  cell,
}: CellProps<RelationReadItem | null, Record<string, never>>) {
  return <RelationValue item={cell} />;
}
