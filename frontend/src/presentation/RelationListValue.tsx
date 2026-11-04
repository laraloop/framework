import { ReadList } from './ReadList';
import type { ListOverflowProps } from './ReadList';
import { Token } from '@astryxdesign/core';
import type { RelationReadItem } from './RelationValue';
export type RelationListContent = { items: RelationReadItem[] };
export type RelationListProps = ListOverflowProps;
export function RelationListValue({
  items,
  overflow,
}: RelationListContent & RelationListProps) {
  return (
    <ReadList
      items={items.map((item, index) => (
        <Token
          key={index}
          label={item.label}
          href={item.url ?? undefined}
          onClick={item.url ? (event) => event.stopPropagation() : undefined}
        />
      ))}
      overflow={overflow}
    />
  );
}
