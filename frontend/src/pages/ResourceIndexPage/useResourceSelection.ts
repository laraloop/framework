import { useState } from 'react';
import { datasetKey, selectionActive } from '../../actions/selection';
import type { BulkSelection } from '../../actions/types';
import type { TableQueryData } from '../../filters/types';

export function useResourceSelection({
  panelKey,
  resourceKey,
  filters,
}: {
  panelKey: string;
  resourceKey: string;
  filters: TableQueryData['filters'];
}) {
  const dataset = datasetKey(panelKey, resourceKey, filters);
  const [selectionState, setSelectionState] = useState<{
    dataset: string;
    value: BulkSelection;
  }>({ dataset, value: { mode: 'ids', ids: [] } });
  const selection =
    selectionState.dataset === dataset
      ? selectionState.value
      : { mode: 'ids' as const, ids: [] };
  if (selectionState.dataset !== dataset)
    setSelectionState({ dataset, value: selection });
  const setSelection = (value: BulkSelection) =>
    setSelectionState({ dataset, value });
  const selected = selectionActive(selection);
  return { selection, setSelection, selected };
}
