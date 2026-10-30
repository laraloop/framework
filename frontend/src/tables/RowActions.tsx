import { HStack, Icon } from '@astryxdesign/core';
import { useAppShellMobile } from '@astryxdesign/core/AppShell';
import { splitActions } from '../actions/actionPlacement';
import { ActionButton } from '../actions/ActionButton';
import { ActionMenu } from '../actions/ActionMenu';
import type { ActionData } from '../actions/types';
export function RowActions({
  actions,
  onAction,
  disabled,
  moreLabel,
}: {
  actions: ActionData[];
  onAction?: (action: ActionData) => void;
  disabled: boolean;
  moreLabel: string;
}) {
  const { isMobile } = useAppShellMobile();
  const { inline, menu } = splitActions(actions, isMobile);
  return (
    <HStack
      gap={1}
      hAlign="end"
      vAlign="center"
      // Portal dismissal must not bubble into the row's open-details interaction.
      onClick={(event) => event.stopPropagation()}
      onKeyDown={(event) => event.stopPropagation()}
    >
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
        label={moreLabel}
        icon={<Icon icon="moreHorizontal" />}
        iconOnly
        variant="ghost"
      />
    </HStack>
  );
}
