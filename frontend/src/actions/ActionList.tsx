import {
  Button,
  HStack,
  IconButton,
  Icon,
  OverflowList,
  DropdownMenu,
  DropdownMenuItem,
} from '@astryxdesign/core';
import { stack, stackItem } from '@astryxdesign/core/Layout';
import { Link, router } from '@inertiajs/react';
import type { ActionData } from './types';
export function ActionList({
  actions,
  onAction,
  disabled = false,
  moreLabel,
  align = 'start',
  compactOverflow = true,
}: {
  actions: ActionData[];
  onAction: (action: ActionData) => void;
  disabled?: boolean;
  moreLabel: string;
  align?: 'start' | 'end';
  compactOverflow?: boolean;
}) {
  if (!actions.length) return null;
  return (
    <HStack
      // The labelled trigger keeps its footprint while the title/summary may shrink.
      width={compactOverflow ? '100%' : 96}
      xstyle={[stackItem({ size: 'static' }), stackItem({ size: 'fill' })]}
    >
      <OverflowList
        xstyle={[
          stackItem({ size: 'fill' }),
          stack({ direction: 'horizontal', mainAlign: align }),
        ]}
        gap={1}
        overflowRenderer={(items) => (
          <DropdownMenu
            hasChevron={!compactOverflow}
            button={{
              label: moreLabel,
              icon: compactOverflow ? (
                <Icon icon="moreHorizontal" />
              ) : undefined,
              isIconOnly: compactOverflow,
              tooltip: compactOverflow ? moreLabel : undefined,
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
          const link = action.behavior.kind === 'link' ? action.behavior : null;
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
          return action.iconOnly ? (
            <IconButton key={action.key} {...props} />
          ) : (
            <Button key={action.key} {...props} />
          );
        })}
      </OverflowList>
    </HStack>
  );
}
