import { Button, HStack, Icon, Text, Toolbar } from '@astryxdesign/core';
import { stackItem } from '@astryxdesign/core/Layout';
import { ActionList } from '../actions/ActionList';
import { selectionSummary } from '../actions/selection';
import type { ActionData, BulkSelection } from '../actions/types';
import type { PageProps } from '../pages/types';
export function BulkActionsToolbar({
  selection,
  actions,
  compact,
  onAction,
  onSelectAll,
  onClear,
  disabled,
  ui,
}: {
  selection: BulkSelection;
  actions: ActionData[];
  compact: boolean;
  onAction: (action: ActionData) => void;
  onSelectAll: () => void;
  onClear: () => void;
  disabled: boolean;
  ui: PageProps['ui'];
}) {
  const actionList = (
    <ActionList
      actions={actions}
      onAction={onAction}
      disabled={disabled}
      moreLabel={ui.more}
      overflowTrigger="label"
    />
  );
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
}
