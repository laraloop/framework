import { describe, expect, it } from 'vitest';
import { ACTION_COLUMN_KEY, dataColumnKey } from './columnIdentity';
import { moveColumn, stickyEdges } from './tableViewState';

describe('table view state', () => {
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
      endKeys: [ACTION_COLUMN_KEY],
    });
  });
});
