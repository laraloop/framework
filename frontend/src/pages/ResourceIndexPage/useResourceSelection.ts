import { useState } from 'react';
import { datasetKey } from '../../actions/selection';
import type { BulkSelection } from '../../actions/types';
import type { TableQueryData } from '../../filters/types';

export function useResourceSelection({
  panelKey,
  resourceKey,
  query,
}: {
  panelKey: string;
  resourceKey: string;
  query: TableQueryData;
}) {
  const dataset = query.valid
    ? datasetKey(panelKey, resourceKey, query.filters)
    : null;
  const [state, setState] = useState<{
    dataset: string | null;
    value: BulkSelection;
  }>({
    dataset,
    value: { mode: 'ids', ids: [] },
  });
  const selection: BulkSelection =
    state.dataset === dataset ? state.value : { mode: 'ids', ids: [] };
  if (state.dataset !== dataset) setState({ dataset, value: selection });
  const setSelection = (value: BulkSelection) => setState({ dataset, value });
  return { selection, setSelection };
}
