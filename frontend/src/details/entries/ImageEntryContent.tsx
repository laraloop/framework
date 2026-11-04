import { ImageValue } from '../../presentation/ImageValue';
import type { ImageContent, ImageProps } from '../../presentation/ImageValue';
import type { EntryRendererProps } from '../types';
export function ImageEntryContent({
  entry,
}: EntryRendererProps<ImageContent, ImageProps>) {
  return <ImageValue {...entry.content} {...entry.props} />;
}
