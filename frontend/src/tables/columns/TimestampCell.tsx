import { TimestampValue } from '../../presentation/TimestampValue';
import type {
  TimestampContent,
  TimestampProps,
} from '../../presentation/TimestampValue';
import type { CellProps } from '../types';
export function TimestampCell({
  column,
  cell,
}: CellProps<TimestampContent, TimestampProps>) {
  return <TimestampValue {...cell} {...column.props} />;
}
