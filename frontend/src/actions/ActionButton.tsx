import { Button, IconButton, Icon } from '@astryxdesign/core';
import { Link } from '@inertiajs/react';
import type { ActionData } from './types';

export function ActionButton({
  action,
  onAction,
  disabled = false,
  primary = false,
}: {
  action: ActionData;
  onAction?: (action: ActionData) => void;
  disabled?: boolean;
  primary?: boolean;
}) {
  const link = action.behavior.kind === 'link' ? action.behavior : null;
  const props = {
    label: action.label,
    icon: action.icon ? <Icon icon={action.icon} /> : undefined,
    isDisabled: disabled || action.disabled || (!link && !onAction),
    variant: action.destructive
      ? ('destructive' as const)
      : primary
        ? ('primary' as const)
        : ('secondary' as const),
    size: 'sm' as const,
    tooltip: action.disabled
      ? (action.denial ?? undefined)
      : action.iconOnly
        ? action.label
        : undefined,
    href: link?.url,
    as: link?.visit === 'inertia' ? Link : undefined,
    onClick: link ? undefined : () => onAction?.(action),
  };
  return action.iconOnly ? <IconButton {...props} /> : <Button {...props} />;
}
