import type { CellProps } from '../types';
import { TextValue, type TextContent } from '../../presentation/TextValue';
export function NumberCell({ cell }: CellProps<TextContent>) {
  return <TextValue {...cell} />;
}
