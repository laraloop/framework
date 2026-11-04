import { LinkValue } from '../../presentation/LinkValue';
import type { LinkContent, LinkProps } from '../../presentation/LinkValue';
import type { EntryRendererProps } from '../types';
export function LinkEntryContent({
  entry,
}: EntryRendererProps<LinkContent, LinkProps>) {
  return <LinkValue {...entry.content} {...entry.props} />;
}
