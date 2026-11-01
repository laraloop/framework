import { Badge } from '@astryxdesign/core';
import type { CellProps } from '@laraloop/core';
export function PostStatusCell({ cell }: CellProps<{ text: string }>) {
  return <Badge label={cell.text} />;
}
