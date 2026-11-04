import { LinkValue } from '../../presentation/LinkValue';
import type { LinkContent, LinkProps } from '../../presentation/LinkValue';
import type { CellProps } from '../types';
export function LinkCell({ column, cell }: CellProps<LinkContent, LinkProps>) {
  return <LinkValue {...cell} {...column.props} />;
}
