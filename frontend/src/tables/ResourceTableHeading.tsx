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
  return (
    <HStack gap={3} vAlign="center" hAlign="between">
      <HStack width={0} xstyle={stackItem({ size: 'fill' })}>
        <Heading
          level={level}
          maxLines={1}
          tabIndex={-1}
          data-action-focus-fallback
        >
          {title}
        </Heading>
      </HStack>
      <StackItem size="static">
        <HStack gap={2} vAlign="center" role="group" aria-label={actionsLabel}>
          {actions}
          {primary}
        </HStack>
      </StackItem>
    </HStack>
  );
}
