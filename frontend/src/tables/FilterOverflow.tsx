import { useRef, useState, type ReactNode } from 'react';
import {
  BottomSheet,
  Button,
  Heading,
  Icon,
  Popover,
  VStack,
} from '@astryxdesign/core';
import type { PageProps } from '../pages/types';
export function FilterOverflow({
  items,
  total,
  ui,
  isMobile,
}: {
  items: { index: number; child: ReactNode }[];
  total: number;
  ui: PageProps['ui'];
  isMobile: boolean;
}) {
  const [open, setOpen] = useState(false);
  const trigger = useRef<HTMLButtonElement>(null);
  const all = items.length === total;
  const button = (
    <Button
      ref={trigger}
      label={all ? ui.showFilters : `+${items.length}`}
      tooltip={ui.showFilters}
      icon={all ? <Icon icon="funnel" /> : undefined}
      isIconOnly={all}
      variant="ghost"
      size="sm"
      onClick={isMobile ? () => setOpen(true) : undefined}
    />
  );
  const content = (
    <VStack gap={3}>
      {items.map((item) => (
        <VStack key={item.index}>{item.child}</VStack>
      ))}
    </VStack>
  );
  return isMobile ? (
    <>
      {button}
      <BottomSheet
        label={ui.filters}
        height="tall"
        isOpen={open}
        onOpenChange={setOpen}
        finalFocusRef={trigger}
        padding={4}
      >
        <VStack gap={4}>
          <Heading level={3}>{ui.filters}</Heading>
          {content}
          <Button label={ui.close} onClick={() => setOpen(false)} />
        </VStack>
      </BottomSheet>
    </>
  ) : (
    <Popover
      label={ui.filters}
      placement="below"
      alignment="end"
      width={280}
      content={content}
    >
      {button}
    </Popover>
  );
}
