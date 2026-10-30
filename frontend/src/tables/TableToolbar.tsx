import type { ReactNode } from 'react';
import { HStack, StackItem } from '@astryxdesign/core';
import type { PageProps } from '../pages/types';
export function TableToolbar({
  ui,
  search,
  viewOptions,
}: {
  ui: PageProps['ui'];
  search?: ReactNode;
  viewOptions: ReactNode;
}) {
  return (
    <HStack
      gap={2}
      vAlign="center"
      width="100%"
      role="group"
      aria-label={ui.tableActions}
    >
      <StackItem size="fill">{search}</StackItem>
      <StackItem size="static">{viewOptions}</StackItem>
    </HStack>
  );
}
