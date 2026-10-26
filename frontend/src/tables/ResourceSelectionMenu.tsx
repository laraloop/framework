import { DropdownMenu, DropdownMenuItem } from '@astryxdesign/core';
import { selectionSummary } from '../actions/selection';
import type { BulkSelection } from '../actions/types';
import type { PageProps } from '../pages/types';

export function ResourceSelectionMenu({
  selection,
  showingSelected,
  onShowSelected,
  onSelectAll,
  onClear,
  disabled,
  ui,
}: {
  selection: BulkSelection;
  showingSelected: boolean;
  onShowSelected: (show: boolean) => void;
  onSelectAll: () => void;
  onClear: () => void;
  disabled: boolean;
  ui: PageProps['ui'];
}) {
  return (
    <DropdownMenu
      button={{
        label: selectionSummary(selection, ui),
        tooltip: selectionSummary(selection, ui),
        variant: 'ghost',
        size: 'sm',
        isDisabled: disabled,
      }}
    >
      <DropdownMenuItem
        label={showingSelected ? ui.showAllRows : ui.showSelected}
        onClick={() => onShowSelected(!showingSelected)}
      />
      {selection.mode === 'ids' && (
        <DropdownMenuItem label={ui.selectAllResults} onClick={onSelectAll} />
      )}
      <DropdownMenuItem label={ui.clearSelection} onClick={onClear} />
    </DropdownMenu>
  );
}
