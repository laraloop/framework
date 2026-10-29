import { useAppShellMobile } from '@astryxdesign/core/AppShell';
import { Button, Heading, HStack, StackItem, Icon } from '@astryxdesign/core';
import { stackItem } from '@astryxdesign/core/Layout';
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
    <HStack gap={3} vAlign="center">
      <HStack width={0} xstyle={stackItem({ size: 'fill' })}>
        <Heading
          level={1}
          maxLines={1}
          tabIndex={-1}
          data-action-focus-fallback
        >
          {title}
        </Heading>
      </HStack>
      <HStack
        width={secondary.length ? (isMobile ? '70%' : 0) : undefined}
        xstyle={stackItem({
          size: secondary.length && !isMobile ? 'fill' : 'static',
        })}
        gap={2}
        vAlign="center"
        role="group"
        aria-label={page.ui.pageActions}
      >
        <StackItem as={HStack} size="static">
          <Button
            label={page.links.back?.label ?? page.ui.index}
            isIconOnly={isMobile}
            icon={isMobile ? <Icon icon="chevronLeft" /> : undefined}
            tooltip={
              isMobile ? (page.links.back?.label ?? page.ui.index) : undefined
            }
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
    </HStack>
  );
}
