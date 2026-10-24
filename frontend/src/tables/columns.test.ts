import { describe, expect, it } from 'vitest';
import {
  ACTION_COLUMN_KEY,
  columnIdentity,
  dataColumnKey,
  hasRowActions,
  moveColumn,
  stickyEdges,
} from './columns';
import type { ActionData } from '../actions/types';

describe('data and technical columns', () => {
  it('keeps public sort names and cell keys independent from plugin identities', () => {
    const keys = [
      '_actions',
      '__xds_selection',
      ACTION_COLUMN_KEY,
      'data:_actions',
    ];
    const columns = keys.map((key) => ({
      key,
      label: key,
      type: 'text',
      props: {},
      sortable: true,
    }));
    const adapted = columns.map(columnIdentity);
    expect(new Set(adapted.map((column) => column.key)).size).toBe(keys.length);
    expect(adapted.map((column) => column.key)).not.toContain(
      ACTION_COLUMN_KEY,
    );
    expect(adapted.map((column) => column.key)).not.toContain(
      '__xds_selection',
    );
    expect(adapted.map((column) => column.sortable)).toEqual(
      keys.map((sortKey) => ({ sortKey })),
    );
    expect(columns.map((column) => column.key)).toEqual(keys);
    const empty = { key: '1', cells: {}, actions: [] };
    expect(hasRowActions([])).toBe(false);
    expect(hasRowActions([empty])).toBe(false);
    expect(
      hasRowActions([
        empty,
        { ...empty, key: '2', actions: [{ disabled: true } as ActionData] },
      ]),
    ).toBe(true);
  });
  it('moves visible columns within their bounds and follows the current sticky edges', () => {
    const keys = ['title', '_actions', 'status'].map(dataColumnKey);
    expect(moveColumn(keys, keys[0], -1)).toBe(keys);
    expect(moveColumn(keys, keys[2], 1)).toBe(keys);
    expect(moveColumn(keys, 'absent', 1)).toBe(keys);
    const moved = moveColumn(keys, keys[0], 1);
    expect(moved).toEqual([keys[1], keys[0], keys[2]]);
    expect(stickyEdges(moved, true, true, false, true)).toEqual({
      startKeys: [keys[1]],
      endKeys: [ACTION_COLUMN_KEY],
    });
    expect(stickyEdges([keys[1]], true, true, false, true)).toEqual({
      startKeys: [keys[1]],
      endKeys: [ACTION_COLUMN_KEY],
    });
    expect(stickyEdges([keys[1]], false, true, false, false)).toEqual({
      startKeys: [],
      endKeys: [],
    });
    expect(stickyEdges(moved, true, true, true, true)).toEqual({
      startKeys: [],
      endKeys: [],
    });
  });
});
