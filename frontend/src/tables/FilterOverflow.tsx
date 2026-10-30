import { useTranslator } from '@astryxdesign/core/i18n';
import { useRef, useState, type ReactNode } from 'react';
import {
  BottomSheet,
  Button,
  Heading,
  Icon,
  Popover,
  VStack,
} from '@astryxdesign/core';
export function FilterOverflow({
  items,
  total,
  isMobile,
}: {
  items: { index: number; child: ReactNode }[];
  total: number;
  isMobile: boolean;
}) {
  const t = useTranslator();
  const [open, setOpen] = useState(false);
  const trigger = useRef<HTMLButtonElement>(null);
  const all = items.length === total;
  const button = (
    <Button
      ref={trigger}
      label={all ? t('@laraloop.table.show_filters') : `+${items.length}`}
      tooltip={t('@laraloop.table.show_filters')}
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
        label={t('@laraloop.table.filters')}
        height="tall"
        isOpen={open}
        onOpenChange={setOpen}
        finalFocusRef={trigger}
        padding={4}
      >
        <VStack gap={4}>
          <Heading level={3}>{t('@laraloop.table.filters')}</Heading>
          {content}
          <Button label={t('@laraloop.close')} onClick={() => setOpen(false)} />
        </VStack>
      </BottomSheet>
    </>
  ) : (
    <Popover
      label={t('@laraloop.table.filters')}
      placement="below"
      alignment="end"
      width={280}
      content={content}
    >
      {button}
    </Popover>
  );
}
