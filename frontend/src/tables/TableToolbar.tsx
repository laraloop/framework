import type { ReactNode } from 'react';
import { Button, HStack, Icon, StackItem, Toolbar } from '@astryxdesign/core';
import { stackItem } from '@astryxdesign/core/Layout';
import { ActionList } from '../actions/ActionList';
import type { ActionData } from '../actions/types';
import type { PageProps } from '../pages/types';
export function TableToolbar({
  standalone,
  compact,
  onAction,
  disabled,
  ui,
  search,
  viewOptions,
  open,
  onOpenChange,
}: {
  standalone: ActionData[];
  compact: boolean;
  onAction?: (action: ActionData) => void;
  disabled: boolean;
  ui: PageProps['ui'];
  search?: ReactNode;
  viewOptions: ReactNode;
  open: boolean;
  onOpenChange: (open: boolean) => void;
}) {
  const actionList = compact && standalone.length > 0 && (
    <ActionList
      actions={standalone}
      onAction={onAction}
      disabled={disabled}
      moreLabel={ui.more}
      overflowTrigger="label"
    />
  );
  const controls = (
    <HStack
      role={!compact ? 'group' : undefined}
      aria-label={!compact ? ui.tableActions : undefined}
      gap={2}
      vAlign="center"
      width="100%"
      xstyle={stackItem({ size: 'fill' })}
    >
      <HStack width={0} xstyle={stackItem({ size: 'fill' })}>
        {actionList}
        {!compact && open && <StackItem size="fill">{search}</StackItem>}
      </HStack>
      {search && (
        <StackItem as={HStack}>
          <Button
            label={ui.filters}
            tooltip={open ? ui.hideFilters : ui.showFilters}
            isIconOnly
            icon={<Icon icon="funnel" />}
            size="sm"
            variant={open ? 'secondary' : 'ghost'}
            aria-expanded={open}
            onClick={() => onOpenChange(!open)}
          />
        </StackItem>
      )}
      <StackItem>{viewOptions}</StackItem>
    </HStack>
  );
  // These siblings share the content flow with banners and Table, so Section sees the real edges.
  return (
    <>
      {compact ? (
        <Toolbar
          label={ui.tableActions}
          size="sm"
          variant="transparent"
          dividers={['bottom']}
          startContent={controls}
        />
      ) : (
        controls
      )}
      {compact && open && search}
    </>
  );
}
