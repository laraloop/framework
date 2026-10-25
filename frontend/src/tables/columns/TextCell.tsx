import type { CellProps } from '../types';
import { TextValue, type TextContent } from '../../presentation/TextValue';
export function TextCell({ cell }: CellProps<TextContent>) {
  return <TextValue {...cell} />;
}
