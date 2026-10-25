import type { CellProps } from '../types';
import { DateValue, type DateContent } from '../../presentation/DateValue';
export function DateCell({ cell }: CellProps<DateContent>) {
  return <DateValue {...cell} />;
}
