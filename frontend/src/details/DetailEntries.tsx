import { MetadataList, MetadataListItem } from '@astryxdesign/core';
import { useRuntime } from '../bootstrap/context';
import type { DetailData } from './types';
export function DetailEntries({ detail }: { detail: DetailData }) {
  const runtime = useRuntime();
  return (
    <MetadataList label={{ position: 'top' }}>
      {detail.entries.map((entry) => {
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
