import { FileValue } from '../../presentation/FileValue';
import type { FileContent } from '../../presentation/FileValue';
import type { CellProps } from '../types';
export function FileCell({ cell }: CellProps<FileContent>) {
  return <FileValue file={cell} />;
}
