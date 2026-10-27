import { Badge } from '@astryxdesign/core';
import type { EntryRendererProps } from '@laraloop/core';
export function PostStatusEntry({
  entry,
}: EntryRendererProps<{ label: string; published: boolean }>) {
  return (
    <Badge
      label={entry.content.label}
      variant={entry.content.published ? 'green' : 'neutral'}
    />
  );
}
