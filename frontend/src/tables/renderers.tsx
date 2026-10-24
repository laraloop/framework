import type { CellProps } from './types';
import {
  TextValue,
  DateValue,
  BooleanValue,
  type TextContent,
  type DateContent,
  type BooleanContent,
} from '../presentation/values';
export function TextCell({ cell }: CellProps<TextContent>) {
  return <TextValue {...cell} />;
}
export function DateCell({ cell }: CellProps<DateContent>) {
  return <DateValue {...cell} />;
}
export function BooleanCell({ cell }: CellProps<BooleanContent>) {
  return <BooleanValue {...cell} />;
}
