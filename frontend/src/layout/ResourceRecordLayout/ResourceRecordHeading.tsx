import { Button, Heading, HStack, Stack, StackItem } from '@astryxdesign/core';
import { stackItem } from '@astryxdesign/core/Layout';
import { useAppShellMobile } from '@astryxdesign/core/AppShell';
import { Link } from '@inertiajs/react';
import { ActionButton } from '../../actions/ActionButton';
import { ActionList } from '../../actions/ActionList';
import type { ActionData } from '../../actions/types';
import type { PageProps } from '../../pages/types';

export function ResourceRecordHeading({
  page,
  title,
  onAction,
  disabled,
}: {
  page: PageProps;
  title: string;
  onAction: (action: ActionData) => void;
  disabled: boolean;
}) {
  const { isMobile } = useAppShellMobile();
  const primary = page.actions.header.find((action) => action.primary);
  const secondary = page.actions.header.filter((action) => !action.primary);
  return (
    <Stack direction={isMobile ? 'vertical' : 'horizontal'} gap={3}>
      <HStack
        width={isMobile ? '100%' : 0}
        xstyle={stackItem({ size: 'fill' })}
      >
        <Heading
          level={1}
          maxLines={2}
          tabIndex={-1}
          data-action-focus-fallback
        >
          {title}
        </Heading>
      </HStack>
      <HStack
        width={isMobile ? '100%' : 0}
        xstyle={stackItem({ size: 'fill' })}
        gap={2}
        vAlign="center"
        role="group"
        aria-label={page.ui.pageActions}
      >
        <StackItem as={HStack} size="static">
          <Button
            label={page.links.back?.label ?? page.ui.index}
            href={page.links.back?.url ?? page.links.index}
            as={Link}
            variant="secondary"
            size="sm"
          />
        </StackItem>
        <ActionList
          actions={secondary}
          onAction={onAction}
          disabled={disabled}
          moreLabel={page.ui.actions}
          align="end"
          overflowTrigger="label"
        />
        {primary && (
          <StackItem as={HStack} size="static">
            <ActionButton
              action={primary}
              onAction={onAction}
              disabled={disabled}
              primary
            />
          </StackItem>
        )}
      </HStack>
    </Stack>
  );
}
