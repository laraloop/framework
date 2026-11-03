import { BadgeListValue } from '../../presentation/BadgeListValue';
import type {
  BadgeListContent,
  BadgeListProps,
} from '../../presentation/BadgeListValue';
import type { CellProps } from '../types';

export function BadgeListCell({
  column,
  cell,
}: CellProps<BadgeListContent, BadgeListProps>) {
  return <BadgeListValue {...cell} {...column.props} />;
}
