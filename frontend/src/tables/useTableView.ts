import { useState } from 'react';
import { useMediaQuery } from '@astryxdesign/core';
import { useTableColumnSettingsState } from '@astryxdesign/core/Table';
import type { ColumnData } from './types';
import { dataColumnKey } from './columnIdentity';
import { moveColumn, stickyEdges } from './tableViewState';

export type TableDensity = 'compact' | 'balanced' | 'spacious';
// Same compact surface as the installed Astryx table-filter recipe.
const COMPACT_SURFACE_QUERY =
  '(max-width: 768px), (max-width: 1024px) and (pointer: coarse) and (hover: none)';

export function useTableView(columns: readonly ColumnData[], actions: boolean) {
  const [activeKeys, setActiveKeys] = useState<readonly string[] | null>(null);
  const [density, setDensity] = useState<TableDensity>('balanced');
  const [start, setStart] = useState(false);
  const [end, setEnd] = useState(false);
  const compact = useMediaQuery(COMPACT_SURFACE_QUERY);
  const keys = activeKeys ?? columns.map((column) => dataColumnKey(column.key));
  const options = columns.map((column) => ({
    key: dataColumnKey(column.key),
    label: column.label,
    isAlwaysVisible: keys.length === 1 && keys[0] === dataColumnKey(column.key),
  }));
  const settings = useTableColumnSettingsState({
    columns: options,
    activeColumnKeys: keys,
    onChangeActiveColumnKeys: setActiveKeys,
  });
  return {
    settings,
    options,
    density,
    setDensity,
    start,
    setStart,
    end,
    setEnd,
    compact,
    actions,
    edges: stickyEdges(keys, start, end, compact, actions),
    move: (key: string, direction: -1 | 1) =>
      setActiveKeys(moveColumn(keys, key, direction)),
  };
}
export type TableView = ReturnType<typeof useTableView>;
