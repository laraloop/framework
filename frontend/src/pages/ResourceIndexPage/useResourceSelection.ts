import { useState } from 'react';
import { datasetKey, selectionActive } from '../../actions/selection';
import type { BulkSelection } from '../../actions/types';
import type { TableQueryData } from '../../filters/types';

export function useResourceSelection({
  panelKey,
  resourceKey,
  filters,
  selectionView,
}: {
  panelKey: string;
  resourceKey: string;
  filters: TableQueryData['filters'];
  selectionView: BulkSelection | null;
}) {
  const dataset = datasetKey(panelKey, resourceKey, filters);
  const [state, setState] = useState({
    dataset,
    source: selectionView,
    value: selectionView ?? { mode: 'ids' as const, ids: [] },
  });
  let selection = state.value;
  if (state.source !== selectionView && selectionView !== null)
    selection = selectionView;
  else if (state.dataset !== dataset && selection.mode === 'all')
    selection = { mode: 'ids', ids: [] };
  if (state.dataset !== dataset || state.source !== selectionView)
    setState({ dataset, source: selectionView, value: selection });
  const setSelection = (value: BulkSelection) =>
    setState({ dataset, source: selectionView, value });
  return { selection, setSelection, selected: selectionActive(selection) };
}
