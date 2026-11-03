import type { CellProps } from '../types';
import { DateValue, type DateContent } from '../../presentation/DateValue';
export function DateTimeCell({ cell }: CellProps<DateContent>) {
  return <DateValue {...cell} />;
}
