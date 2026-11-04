import type { ReactNode } from 'react';
import {
  Button,
  HStack,
  OverflowList,
  Popover,
  Text,
} from '@astryxdesign/core';
import type { OverflowItem } from '@astryxdesign/core';
import { useTranslator } from '@astryxdesign/core/i18n';

export type ListOverflowProps = {
  overflow?: {
    minVisibleItems: number;
    maxVisibleItems: number | null;
    maxRows: number;
  };
};

function ListOverflow({ items }: { items: OverflowItem[] }) {
  const t = useTranslator();
  const label = t('@laraloop.badge_list.more', { count: items.length });
  // Each renderer instance owns its Popover: the inert measurement copy cannot open with the visible trigger.
  return (
    <Popover
      label={label}
      content={
        <HStack gap={1} wrap="wrap">
          {items.map((item) => item.child)}
        </HStack>
      }
    >
      <Button
        label={`+${items.length}`}
        aria-label={label}
        size="sm"
        variant="ghost"
      />
    </Popover>
  );
}

export function ReadList({
  items,
  overflow,
}: { items: ReactNode[] } & ListOverflowProps) {
  if (!items.length) return <Text>—</Text>;
  if (!overflow)
    return (
      <HStack gap={1} wrap="wrap">
        {items}
      </HStack>
    );
  return (
    <OverflowList
      gap={1}
      minVisibleItems={overflow.minVisibleItems}
      maxVisibleItems={overflow.maxVisibleItems ?? undefined}
      maxRows={overflow.maxRows}
      overflowRenderer={(hidden) => <ListOverflow items={hidden} />}
    >
      {items}
    </OverflowList>
  );
}
