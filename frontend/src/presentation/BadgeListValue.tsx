import {
  Badge,
  Button,
  HStack,
  OverflowList,
  Popover,
  Text,
} from '@astryxdesign/core';
import type { OverflowItem } from '@astryxdesign/core';
import { useTranslator } from '@astryxdesign/core/i18n';

export type BadgeListContent = { items: string[] };
export type BadgeListProps = {
  overflow?: {
    minVisibleItems: number;
    maxVisibleItems: number | null;
    maxRows: number;
  };
};

function BadgeOverflow({ items }: { items: OverflowItem[] }) {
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

export function BadgeListValue({
  items,
  overflow,
}: BadgeListContent & BadgeListProps) {
  if (!items.length) return <Text>—</Text>;
  const badges = items.map((label, index) => (
    <Badge key={index} label={label} />
  ));
  if (!overflow)
    return (
      <HStack gap={1} wrap="wrap">
        {badges}
      </HStack>
    );
  return (
    <OverflowList
      gap={1}
      minVisibleItems={overflow.minVisibleItems}
      maxVisibleItems={overflow.maxVisibleItems ?? undefined}
      maxRows={overflow.maxRows}
      overflowRenderer={(hidden) => <BadgeOverflow items={hidden} />}
    >
      {badges}
    </OverflowList>
  );
}
