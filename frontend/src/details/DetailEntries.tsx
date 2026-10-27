import { MetadataList, MetadataListItem } from '@astryxdesign/core';
import { useRuntime } from '../bootstrap/context';
import type { EntryData } from './types';
export function DetailEntries({
  entries,
  labelPosition,
}: {
  entries: EntryData[];
  labelPosition: 'top' | 'start';
}) {
  const runtime = useRuntime();
  return (
    <MetadataList label={{ position: labelPosition }}>
      {entries.map((entry) => {
        const Content = runtime.entry(entry.type);
        return (
          <MetadataListItem key={entry.key} label={entry.label}>
            <Content entry={entry} />
          </MetadataListItem>
        );
      })}
    </MetadataList>
  );
}
