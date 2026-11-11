import { Text } from '@astryxdesign/core';
import * as stylex from '@stylexjs/stylex';
import type { EntryRendererProps } from '@laraloop/core';

const styles = stylex.create({
  paragraph: { whiteSpace: 'pre-wrap' },
});

export function ParagraphEntryContent({
  entry,
}: EntryRendererProps<{ text: string | null }>) {
  return <Text xstyle={styles.paragraph}>{entry.content.text ?? '—'}</Text>;
}
