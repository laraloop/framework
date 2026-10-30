import {
  Button,
  HStack,
  Icon,
  StackItem,
  Text,
  Toolbar,
} from '@astryxdesign/core';
import { splitActions } from '../actions/actionPlacement';
import { ActionMenu } from '../actions/ActionMenu';
import { ActionButton } from '../actions/ActionButton';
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
  const { inline, menu } = splitActions(actions, compact);
  return (
    <Toolbar
      label={ui.tableActions}
      size="sm"
      variant="muted"
      dividers={['bottom']}
      startContent={
        <HStack
          width="100%"
          wrap="wrap"
          gap={2}
          hAlign="between"
          vAlign="center"
        >
          <StackItem size="fill">
            <HStack width="100%" gap={1} vAlign="center" wrap="wrap">
              {inline.map((action) => (
                <ActionButton
                  key={action.key}
                  action={action}
                  onAction={onAction}
                  disabled={disabled}
                />
              ))}
              <ActionMenu
                actions={menu}
                onAction={onAction}
                disabled={disabled}
                label={ui.bulkActions}
                icon={<Icon icon="laraloop:bulk" />}
                variant="ghost"
              />
            </HStack>
          </StackItem>
          <StackItem size="fill">
            <HStack gap={2} hAlign="end" vAlign="center">
              <Text color="secondary" role="status" aria-live="polite">
                {selection.mode === 'all'
                  ? `${ui.allSelected} · ${ui.excluded.replace(':count', String(selection.excluded.length))}`
                  : ui.selected.replace(':count', String(selection.ids.length))}
              </Text>
              {selection.mode !== 'all' && (
                <Button
                  label={ui.selectAll}
                  tooltip={ui.selectAllMatching}
                  icon={<Icon icon="laraloop:list-checks" />}
                  size="sm"
                  variant="ghost"
                  isDisabled={disabled}
                  onClick={onSelectAll}
                />
              )}
              <Button
                label={ui.clearSelection}
                tooltip={ui.clearSelection}
                icon={<Icon icon="close" />}
                isIconOnly
                size="sm"
                variant="ghost"
                isDisabled={disabled}
                onClick={onClear}
              />
            </HStack>
          </StackItem>
        </HStack>
      }
    />
  );
}
