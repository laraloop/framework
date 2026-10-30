import { useTranslator } from '@astryxdesign/core/i18n';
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
export function BulkActionsToolbar({
  selection,
  actions,
  compact,
  onAction,
  onSelectAll,
  onClear,
  disabled,
}: {
  selection: BulkSelection;
  actions: ActionData[];
  compact: boolean;
  onAction: (action: ActionData) => void;
  onSelectAll: () => void;
  onClear: () => void;
  disabled: boolean;
}) {
  const t = useTranslator();
  const { inline, menu } = splitActions(actions, compact);
  return (
    <Toolbar
      label={t('@laraloop.table.actions')}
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
                label={t('@laraloop.bulk_actions')}
                icon={<Icon icon="laraloop:bulk" />}
                variant="ghost"
              />
            </HStack>
          </StackItem>
          <StackItem size="fill">
            <HStack gap={2} hAlign="end" vAlign="center">
              <Text color="secondary" role="status" aria-live="polite">
                {selection.mode === 'all'
                  ? t('@laraloop.selection.all_excluded', {
                      count: selection.excluded.length,
                    })
                  : t('@laraloop.selection.selected', {
                      count: selection.ids.length,
                    })}
              </Text>
              {selection.mode !== 'all' && (
                <Button
                  label={t('@laraloop.select_all')}
                  tooltip={t('@laraloop.select_all_matching')}
                  icon={<Icon icon="laraloop:list-checks" />}
                  size="sm"
                  variant="ghost"
                  isDisabled={disabled}
                  onClick={onSelectAll}
                />
              )}
              <Button
                label={t('@laraloop.clear_selection')}
                tooltip={t('@laraloop.clear_selection')}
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
