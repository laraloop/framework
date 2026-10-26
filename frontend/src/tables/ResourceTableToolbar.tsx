import { useState, type ReactNode } from 'react';
import {
  Button,
  HStack,
  Icon,
  StackItem,
  Text,
  Toolbar,
} from '@astryxdesign/core';
import { stackItem } from '@astryxdesign/core/Layout';
import { ActionList } from '../actions/ActionList';
import { selectionActive, selectionSummary } from '../actions/selection';
import type { ActionData, BulkSelection } from '../actions/types';
import type { PageProps } from '../pages/types';

export function ResourceTableToolbar({
  selection,
  actions,
  standalone,
  compact,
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
  standalone: ActionData[];
  compact: boolean;
  onAction: (action: ActionData) => void;
  onSelectAll: () => void;
  onClear: () => void;
  disabled: boolean;
  ui: PageProps['ui'];
  search: ReactNode;
  viewOptions: ReactNode;
}) {
  const selected = selectionActive(selection);
  const [open, setOpen] = useState(true);
  const currentActions = selected ? actions : compact ? standalone : [];
  const actionList = currentActions.length > 0 && (
    <ActionList
      actions={currentActions}
      onAction={onAction}
      disabled={disabled}
      moreLabel={ui.more}
      overflowTrigger="label"
    />
  );
  if (selected)
    return (
      <Toolbar
        label={ui.tableActions}
        size="sm"
        variant="muted"
        dividers={['bottom']}
        startContent={
          <HStack
            gap={2}
            vAlign="center"
            width="100%"
            xstyle={stackItem({ size: 'fill' })}
          >
            <HStack
              width={0}
              vAlign="center"
              xstyle={stackItem({ size: 'fill' })}
            >
              {actionList}
            </HStack>
            <HStack
              hAlign="end"
              width={compact ? 0 : undefined}
              xstyle={stackItem({ size: compact ? 'fill' : 'static' })}
            >
              <Text type="supporting" color="secondary" maxLines={1}>
                {selectionSummary(selection, ui)}
              </Text>
            </HStack>
            <HStack
              gap={1}
              vAlign="center"
              xstyle={stackItem({ size: 'static' })}
            >
              <Button
                label={ui.selectAll}
                size="sm"
                variant="ghost"
                isDisabled={
                  disabled ||
                  (selection.mode === 'all' && selection.excluded.length === 0)
                }
                onClick={onSelectAll}
              />
              <Button
                label={ui.unselectAll}
                tooltip={ui.unselectAll}
                icon={<Icon icon="close" />}
                isIconOnly
                size="sm"
                variant="ghost"
                isDisabled={disabled}
                onClick={onClear}
              />
            </HStack>
          </HStack>
        }
      />
    );
  const controls = (
    <HStack
      role={!compact ? 'group' : undefined}
      aria-label={!compact ? ui.tableActions : undefined}
      gap={2}
      vAlign="center"
      width="100%"
      xstyle={stackItem({ size: 'fill' })}
    >
      <HStack width={0} xstyle={stackItem({ size: 'fill' })}>
        {actionList}
        {!compact && open && <StackItem size="fill">{search}</StackItem>}
      </HStack>
      <StackItem as={HStack}>
        <Button
          label={ui.filters}
          tooltip={open ? ui.hideFilters : ui.showFilters}
          isIconOnly
          icon={<Icon icon="funnel" />}
          size="sm"
          variant={open ? 'secondary' : 'ghost'}
          aria-expanded={open}
          onClick={() => setOpen(!open)}
        />
      </StackItem>
      <StackItem>{viewOptions}</StackItem>
    </HStack>
  );
  // These siblings share the content flow with banners and Table, so Section sees the real edges.
  return (
    <>
      {compact ? (
        <Toolbar
          label={ui.tableActions}
          size="sm"
          variant="transparent"
          dividers={['bottom']}
          startContent={controls}
        />
      ) : (
        controls
      )}
      {compact && open && search}
    </>
  );
}
