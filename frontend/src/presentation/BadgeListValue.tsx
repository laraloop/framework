import { Badge } from '@astryxdesign/core';
import { ReadList } from './ReadList';
import type { ListOverflowProps } from './ReadList';
export type BadgeListContent = { items: string[] };
export type BadgeListProps = ListOverflowProps;
export function BadgeListValue({
  items,
  overflow,
}: BadgeListContent & BadgeListProps) {
  return (
    <ReadList
      items={items.map((label, index) => (
        <Badge key={index} label={label} />
      ))}
      overflow={overflow}
    />
  );
}
