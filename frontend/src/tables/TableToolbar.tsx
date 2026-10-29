import type { ReactNode } from 'react';
import { HStack, StackItem, VStack } from '@astryxdesign/core';
import { ActionList } from '../actions/ActionList';
import type { ActionData } from '../actions/types';
import type { PageProps } from '../pages/types';
export function TableToolbar({
  standalone,
  compact,
  onAction,
  disabled,
  ui,
  search,
  viewOptions,
}: {
  standalone: ActionData[];
  compact: boolean;
  onAction?: (action: ActionData) => void;
  disabled: boolean;
  ui: PageProps['ui'];
  search?: ReactNode;
  viewOptions: ReactNode;
}) {
  return (
    <VStack gap={2} width="100%" role="group" aria-label={ui.tableActions}>
      {compact && standalone.length > 0 && (
        <ActionList
          actions={standalone}
          onAction={onAction}
          disabled={disabled}
          moreLabel={ui.more}
          overflowTrigger="label"
        />
      )}
      <HStack gap={2} vAlign="start" width="100%">
        <StackItem size="fill">{search}</StackItem>
        <StackItem size="static">{viewOptions}</StackItem>
      </HStack>
    </VStack>
  );
}
