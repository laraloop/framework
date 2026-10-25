import type { EntryRendererProps } from '../types';
import {
  BooleanValue,
  type BooleanContent,
} from '../../presentation/BooleanValue';
export function BooleanEntryContent({
  entry,
}: EntryRendererProps<BooleanContent>) {
  return <BooleanValue {...entry.content} />;
}
