import type { ReactNode } from 'react';
import { Heading, HStack, StackItem } from '@astryxdesign/core';
import { stackItem } from '@astryxdesign/core/Layout';
export function ResourceTableHeading({
  title,
  primary,
  actions,
  actionsLabel,
  level = 1,
}: {
  title: string;
  primary?: ReactNode;
  actions?: ReactNode;
  actionsLabel: string;
  level?: 1 | 2;
}) {
  const heading = (
    <Heading
      level={level}
      xstyle={primary === undefined ? stackItem({ size: 'fill' }) : undefined}
      maxLines={1}
      tabIndex={-1}
      data-action-focus-fallback
    >
      {title}
    </Heading>
  );
  return (
    <HStack gap={4} vAlign="center" hAlign="between">
      {primary !== undefined ? (
        <HStack width={0} xstyle={stackItem({ size: 'fill' })}>
          {heading}
        </HStack>
      ) : (
        heading
      )}
      <HStack
        gap={2}
        vAlign="center"
        hAlign="end"
        width={primary !== undefined && actions ? 0 : undefined}
        xstyle={
          primary !== undefined
            ? stackItem({ size: actions ? 'fill' : 'static' })
            : [stackItem({ size: 'static' }), stackItem({ size: 'fill' })]
        }
        role="group"
        aria-label={actionsLabel}
      >
        {primary !== undefined && actions ? (
          <HStack width={0} xstyle={stackItem({ size: 'fill' })}>
            {actions}
          </HStack>
        ) : (
          actions
        )}
        {primary && <StackItem as={HStack}>{primary}</StackItem>}
      </HStack>
    </HStack>
  );
}
