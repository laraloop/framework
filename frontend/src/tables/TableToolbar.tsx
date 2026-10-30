import { useTranslator } from '@astryxdesign/core/i18n';
import type { ReactNode } from 'react';
import { HStack, StackItem } from '@astryxdesign/core';
export function TableToolbar({
  search,
  viewOptions,
}: {
  search?: ReactNode;
  viewOptions: ReactNode;
}) {
  const t = useTranslator();
  return (
    <HStack
      gap={2}
      vAlign="center"
      width="100%"
      role="group"
      aria-label={t('@laraloop.table.actions')}
    >
      <StackItem size="fill">{search}</StackItem>
      <HStack vAlign="center">{viewOptions}</HStack>
    </HStack>
  );
}
