import { BadgeValue } from '../../presentation/BadgeValue';
import type { BadgeContent } from '../../presentation/BadgeValue';
import type { CellProps } from '../types';
export function BadgeCell({ cell }: CellProps<BadgeContent>) {
  return <BadgeValue {...cell} />;
}
