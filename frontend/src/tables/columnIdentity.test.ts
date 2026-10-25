import { describe, expect, it } from 'vitest';
import {
  ACTION_COLUMN_KEY,
  columnIdentity,
  hasRowActions,
} from './columnIdentity';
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
});
