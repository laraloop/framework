import { useAppShellMobile } from '@astryxdesign/core/AppShell';
import { ActionButton } from './ActionButton';
import { ActionMenu } from './ActionMenu';
import { splitActions } from './actionPlacement';
import type { ActionData } from './types';

export function HeaderActions({
  actions,
  onAction,
  disabled,
  label,
}: {
  actions: ActionData[];
  onAction: (action: ActionData) => void;
  disabled: boolean;
  label: string;
}) {
  const { isMobile } = useAppShellMobile();
  const { inline, menu } = splitActions(actions, isMobile);
  return (
    <>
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
        label={label}
      />
    </>
  );
}
