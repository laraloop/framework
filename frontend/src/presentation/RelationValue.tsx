import { Link } from '@astryxdesign/core';
import { TextValue } from './TextValue';
export type RelationReadItem = { label: string; url: string | null };
export function RelationValue({ item }: { item: RelationReadItem | null }) {
  if (!item?.url) return <TextValue text={item?.label ?? null} />;
  return (
    <Link href={item.url} onClick={(event) => event.stopPropagation()}>
      {item.label}
    </Link>
  );
}
