import {
  HStack,
  StackItem,
  Icon,
  OverflowList,
  DropdownMenu,
  DropdownMenuItem,
} from '@astryxdesign/core';
import { stack } from '@astryxdesign/core/Layout';
import { router } from '@inertiajs/react';
import { ActionButton } from './ActionButton';
import type { ActionData } from './types';
export function ActionList({
  actions,
  onAction,
  disabled = false,
  moreLabel,
  align = 'start',
  overflowTrigger = 'icon',
}: {
  actions: ActionData[];
  onAction?: (action: ActionData) => void;
  disabled?: boolean;
  moreLabel: string;
  align?: 'start' | 'end';
  overflowTrigger?: 'icon' | 'label';
}) {
  if (!actions.length) return null;
  return (
    <StackItem size="fill">
      <HStack hAlign={align}>
        <OverflowList
          behavior="observeParent"
          // OverflowList fills its parent when overflowing; align its contents too.
          xstyle={stack({ direction: 'horizontal', mainAlign: align })}
          gap={1}
          overflowRenderer={(items) => (
            <DropdownMenu
              hasChevron={overflowTrigger === 'label'}
              button={{
                label: moreLabel,
                icon:
                  overflowTrigger === 'icon' ? (
                    <Icon icon="moreHorizontal" />
                  ) : undefined,
                isIconOnly: overflowTrigger === 'icon',
                tooltip: overflowTrigger === 'icon' ? moreLabel : undefined,
                variant: 'ghost',
                size: 'sm',
              }}
            >
              {items.map(({ index }) => {
                const action = actions[index];
                const link =
                  action.behavior.kind === 'link' ? action.behavior : null;
                return (
                  <DropdownMenuItem
                    key={action.key}
                    label={action.label}
                    icon={action.icon ? <Icon icon={action.icon} /> : undefined}
                    description={action.denial ?? undefined}
                    isDisabled={
                      disabled || action.disabled || (!link && !onAction)
                    }
                    variant={action.destructive ? 'destructive' : 'default'}
                    href={link?.url}
                    onClick={(event) => {
                      if (link?.visit === 'inertia') {
                        event.preventDefault();
                        router.visit(link.url);
                      } else if (!link) onAction?.(action);
                    }}
                  />
                );
              })}
            </DropdownMenu>
          )}
        >
          {actions.map((action) => (
            // One measurable flex item contains tooltip nodes without an inline baseline gap.
            <StackItem as={HStack} key={action.key}>
              <ActionButton
                action={action}
                onAction={onAction}
                disabled={disabled}
              />
            </StackItem>
          ))}
        </OverflowList>
      </HStack>
    </StackItem>
  );
}
