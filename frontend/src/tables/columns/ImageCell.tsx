import { ImageValue } from '../../presentation/ImageValue';
import type { ImageContent, ImageProps } from '../../presentation/ImageValue';
import type { CellProps } from '../types';
export function ImageCell({
  column,
  cell,
}: CellProps<ImageContent, ImageProps>) {
  return <ImageValue {...cell} {...column.props} />;
}
