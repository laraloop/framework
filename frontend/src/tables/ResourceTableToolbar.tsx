import { useState, type ReactNode } from 'react';
import { Button, HStack, Icon, StackItem, Toolbar } from '@astryxdesign/core';
import { stackItem } from '@astryxdesign/core/Layout';
import { ResourceSelectionMenu } from './ResourceSelectionMenu';
import { ActionList } from '../actions/ActionList';
import { selectionActive } from '../actions/selection';
import type { ActionData, BulkSelection } from '../actions/types';
import type { PageProps } from '../pages/types';

export function ResourceTableToolbar({
  selection,
  actions,
  standalone,
  compact,
  onAction,
  showingSelected,
  onShowSelected,
  onSelectAll,
  onClear,
  disabled,
  ui,
  search,
  viewOptions,
}: {
  selection: BulkSelection;
  actions: ActionData[];
  standalone: ActionData[];
  compact: boolean;
  onAction: (action: ActionData) => void;
  showingSelected: boolean;
  onShowSelected: (show: boolean) => void;
  onSelectAll: () => void;
  onClear: () => void;
  disabled: boolean;
  ui: PageProps['ui'];
  search: ReactNode;
  viewOptions: ReactNode;
}) {
  const selected = selectionActive(selection) || showingSelected;
  const [searchState, setSearchState] = useState({ selected, open: !selected });
  const open = searchState.selected === selected ? searchState.open : !selected;
  if (searchState.selected !== selected) setSearchState({ selected, open });
  const separateSearch = compact || selected;
  const currentActions = selected ? actions : compact ? standalone : [];
  const controls = (
    <HStack
      role={!separateSearch ? 'group' : undefined}
      aria-label={!separateSearch ? ui.tableActions : undefined}
      gap={2}
      vAlign="center"
      width="100%"
      xstyle={stackItem({ size: 'fill' })}
    >
      <HStack width={0} xstyle={stackItem({ size: 'fill' })}>
        {currentActions.length > 0 && (
          <ActionList
            actions={currentActions}
            onAction={onAction}
            disabled={disabled}
            moreLabel={ui.more}
            overflowTrigger="label"
          />
        )}
        {!separateSearch && open && <StackItem size="fill">{search}</StackItem>}
      </HStack>
      {selected && (
        <HStack
          maxWidth="50%"
          hAlign="end"
          xstyle={stackItem({ size: 'static' })}
        >
          <ResourceSelectionMenu
            selection={selection}
            showingSelected={showingSelected}
            onShowSelected={onShowSelected}
            onSelectAll={onSelectAll}
            onClear={onClear}
            disabled={disabled}
            ui={ui}
          />
        </HStack>
      )}
      <StackItem as={HStack}>
        <Button
          label={ui.filters}
          tooltip={open ? ui.hideFilters : ui.showFilters}
          isIconOnly
          icon={<Icon icon="funnel" />}
          size="sm"
          variant={open ? 'secondary' : 'ghost'}
          aria-expanded={open}
          onClick={() => setSearchState({ selected, open: !open })}
        />
      </StackItem>
      {!selected && <StackItem>{viewOptions}</StackItem>}
    </HStack>
  );
  // Keep Toolbar beside Table so Section's edge compensation follows the real content edges.
  return (
    <>
      {separateSearch ? (
        <Toolbar
          label={ui.tableActions}
          size="sm"
          variant={selected ? 'muted' : 'transparent'}
          dividers={['bottom']}
          startContent={controls}
        />
      ) : (
        controls
      )}
      {separateSearch && open && search}
    </>
  );
}
