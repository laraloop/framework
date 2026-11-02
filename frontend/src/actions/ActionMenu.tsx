import { DropdownMenu, Icon } from '@astryxdesign/core';
import type { ReactNode } from 'react';
import { router } from '@inertiajs/react';
import type { ActionData } from './types';

export function ActionMenu({
  actions,
  onAction,
  disabled = false,
  label,
  icon,
  iconOnly = false,
  variant = 'secondary',
}: {
  actions: ActionData[];
  onAction?: (action: ActionData) => void;
  disabled?: boolean;
  label: string;
  icon?: ReactNode;
  iconOnly?: boolean;
  variant?: 'ghost' | 'secondary';
}) {
  if (!actions.length) return null;
  // Keep the native button config: it owns the adaptive sheet title and conditional icon-only presentation.
  return (
    <DropdownMenu
      presentation="adaptive"
      hasChevron={!iconOnly}
      button={{
        label,
        icon,
        isIconOnly: iconOnly,
        tooltip: iconOnly ? label : undefined,
        variant,
        size: 'sm',
        isDisabled: disabled,
      }}
      items={actions.map((action) => {
        const link = action.behavior.kind === 'link' ? action.behavior : null;
        return {
          key: action.key,
          label: action.label,
          icon: action.icon ? <Icon icon={action.icon} /> : undefined,
          description: action.denial ?? undefined,
          isDisabled: disabled || action.disabled || (!link && !onAction),
          variant: action.destructive ? 'destructive' : 'default',
          href: link?.url,
          onClick: (event) => {
            if (link?.visit === 'inertia') {
              event.preventDefault();
              router.visit(link.url);
            } else if (!link) onAction?.(action);
          },
        };
      })}
    />
  );
}
