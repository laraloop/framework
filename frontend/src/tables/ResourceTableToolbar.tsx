import type { ReactNode } from 'react';
import {
  Button,
  HStack,
  Icon,
  IconButton,
  Section,
  StackItem,
  Text,
} from '@astryxdesign/core';
import { stackItem } from '@astryxdesign/core/Layout';
import { ActionList } from '../actions/ActionList';
import { selectionActive, selectionSummary } from '../actions/selection';
import type { ActionData, BulkSelection } from '../actions/types';
import type { PageProps } from '../pages/types';

export function ResourceTableToolbar({
  selection,
  actions,
  onAction,
  onSelectAll,
  onClear,
  disabled,
  ui,
  search,
  viewOptions,
}: {
  selection: BulkSelection;
  actions: ActionData[];
  onAction: (action: ActionData) => void;
  onSelectAll: () => void;
  onClear: () => void;
  disabled: boolean;
  ui: PageProps['ui'];
  search: ReactNode;
  viewOptions: ReactNode;
}) {
  const selected = selectionActive(selection);
  if (!selected) {
    return (
      <HStack
        gap={2}
        vAlign="center"
        paddingBlockEnd={2}
        role="group"
        aria-label={ui.tableActions}
      >
        <StackItem size="fill">{search}</StackItem>
        <StackItem>{viewOptions}</StackItem>
      </HStack>
    );
  }
  return (
    <Section
      variant="muted"
      paddingInline={3}
      paddingBlock={1.5}
      role="group"
      aria-label={ui.tableActions}
    >
      <HStack gap={2} vAlign="center" minHeight={32}>
        <ActionList
          actions={actions}
          onAction={onAction}
          disabled={disabled}
          moreLabel={ui.actions}
          overflowTrigger="label"
        />
        <HStack
          gap={1}
          vAlign="center"
          hAlign="end"
          xstyle={stackItem({ size: 'fill' })}
        >
          <Text type="supporting" color="secondary" maxLines={1}>
            {selectionSummary(selection, ui)}
          </Text>
          {selection.mode === 'ids' && (
            <Button
              label={ui.selectAllResults}
              variant="ghost"
              size="sm"
              isDisabled={disabled}
              onClick={onSelectAll}
            />
          )}
          <IconButton
            label={ui.clearSelection}
            tooltip={ui.clearSelection}
            icon={<Icon icon="close" />}
            variant="ghost"
            size="sm"
            isDisabled={disabled}
            onClick={onClear}
          />
        </HStack>
      </HStack>
    </Section>
  );
}
