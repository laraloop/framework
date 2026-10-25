import type { CellProps } from '../types';
import {
  BooleanValue,
  type BooleanContent,
} from '../../presentation/BooleanValue';
export function BooleanCell({ cell }: CellProps<BooleanContent>) {
  return <BooleanValue {...cell} />;
}
