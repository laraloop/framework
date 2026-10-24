import type { ReactNode } from 'react';
import { Button, HStack, Text, Toolbar, VStack } from '@astryxdesign/core';
import { ActionList } from '../actions/ActionList';
import { selectionActive, selectionSummary } from '../actions/selection';
import type { ActionData, BulkSelection } from '../actions/types';
import type { PageProps } from '../pages/types';

export function ResourceTableToolbar({
  selection,
  actions,
  onAction,
  onSelectAll,
  onClear,
  disabled,
  ui,
  search,
  viewOptions,
}: {
  selection: BulkSelection;
  actions: ActionData[];
  onAction: (action: ActionData) => void;
  onSelectAll: () => void;
  onClear: () => void;
  disabled: boolean;
  ui: PageProps['ui'];
  search: ReactNode;
  viewOptions: ReactNode;
}) {
  const selected = selectionActive(selection);
  return (
    <Toolbar
      className="laraloop-table-toolbar"
      label={ui.tableActions}
      gap={2}
      startContent={
        <VStack width="100%" gap={2}>
          {selected ? (
            <>
              <Text>{selectionSummary(selection, ui)}</Text>
              <ActionList
                actions={actions}
                onAction={onAction}
                disabled={disabled}
                moreLabel={ui.moreActions}
              />
              <HStack gap={2} wrap="wrap">
                {selection.mode === 'ids' && (
                  <Button
                    label={ui.selectAllResults}
                    variant="ghost"
                    isDisabled={disabled}
                    onClick={onSelectAll}
                  />
                )}
                <Button
                  label={ui.clearSelection}
                  variant="ghost"
                  isDisabled={disabled}
                  onClick={onClear}
                />
              </HStack>
            </>
          ) : (
            search
          )}
        </VStack>
      }
      endContent={selected ? undefined : viewOptions}
    />
  );
}
