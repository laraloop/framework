import {
  Button,
  HStack,
  StackItem,
  IconButton,
  Icon,
  OverflowList,
  DropdownMenu,
  DropdownMenuItem,
} from '@astryxdesign/core';
import { stack } from '@astryxdesign/core/Layout';
import { Link, router } from '@inertiajs/react';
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
  onAction: (action: ActionData) => void;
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
                    isDisabled={disabled || action.disabled}
                    variant={action.destructive ? 'destructive' : 'default'}
                    href={link?.url}
                    onClick={(event) => {
                      if (link?.visit === 'inertia') {
                        event.preventDefault();
                        router.visit(link.url);
                      } else if (!link) onAction(action);
                    }}
                  />
                );
              })}
            </DropdownMenu>
          )}
        >
          {actions.map((action) => {
            const link =
              action.behavior.kind === 'link' ? action.behavior : null;
            const props = {
              label: action.label,
              icon: action.icon ? <Icon icon={action.icon} /> : undefined,
              isDisabled: disabled || action.disabled,
              variant: action.destructive
                ? ('destructive' as const)
                : ('secondary' as const),
              size: 'sm' as const,
              tooltip: action.disabled
                ? (action.denial ?? undefined)
                : action.iconOnly
                  ? action.label
                  : undefined,
              href: link?.url,
              as: link?.visit === 'inertia' ? Link : undefined,
              onClick: link ? undefined : () => onAction(action),
            };
            // One measurable flex item contains tooltip nodes without an inline baseline gap.
            return (
              <StackItem as={HStack} key={action.key}>
                {action.iconOnly ? (
                  <IconButton {...props} />
                ) : (
                  <Button {...props} />
                )}
              </StackItem>
            );
          })}
        </OverflowList>
      </HStack>
    </StackItem>
  );
}
