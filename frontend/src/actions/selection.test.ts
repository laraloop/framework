import { expect, it } from 'vitest';
import {
  datasetKey,
  normalizeSelection,
  isSelected,
  selectKeys,
  selectionActive,
  selectionSummary,
} from './selection';
it('keeps explicit IDs across pages and turns page toggles into global exclusions', () => {
  let selection = selectKeys({ mode: 'ids', ids: [] }, ['1', '2'], true);
  selection = selectKeys(selection, ['2', '3'], true);
  expect(selection).toEqual({ mode: 'ids', ids: ['1', '2', '3'] });
  expect(selectKeys(selection, ['3'], false)).toEqual({
    mode: 'ids',
    ids: ['1', '2'],
  });
  const all = selectKeys({ mode: 'all', excluded: [] }, ['1', '2'], false);
  expect(all).toEqual({ mode: 'all', excluded: ['1', '2'] });
  expect(isSelected(all, '3')).toBe(true);
  expect(selectKeys(all, ['2'], true)).toEqual({
    mode: 'all',
    excluded: ['1'],
  });
  expect(selectionActive({ mode: 'ids', ids: [] })).toBe(false);
  expect(selectionActive({ mode: 'all', excluded: [] })).toBe(true);
});
it('identifies the confirmed dataset without object identity, sort or pagination', () => {
  const filters = [{ field: 'status', value: 'draft' }];
  expect(datasetKey(['p', 'r'], filters)).toBe(
    datasetKey(['p', 'r'], structuredClone(filters)),
  );
  expect(datasetKey(['p', 'r'], filters)).not.toBe(
    datasetKey(['p', 'other'], filters),
  );
  expect(datasetKey(['p', 'r'], filters)).not.toBe(datasetKey(['p', 'r'], []));
});

it('describes the selection without implying an authorized or modified count', () => {
  const ui = {
    selected: ':count selected',
    allSelected: 'All results selected',
    excluded: ':count excluded',
  };
  expect(selectionSummary({ mode: 'ids', ids: ['one', 'two'] }, ui)).toBe(
    '2 selected',
  );
  expect(selectionSummary({ mode: 'all', excluded: [] }, ui)).toBe(
    'All results selected',
  );
  expect(selectionSummary({ mode: 'all', excluded: ['one', 'two'] }, ui)).toBe(
    'All results selected · 2 excluded',
  );
});

it('separates Related registrations, parents and relations from Index', () => {
  const context = [
    'panel',
    'parent:default',
    '0007',
    'comments',
    'child:moderation',
  ];
  const original = datasetKey(context, []);
  for (let index = 0; index < context.length; index++) {
    const changed = [...context];
    changed[index] += ':other';
    expect(datasetKey(changed, [])).not.toBe(original);
  }
  expect(datasetKey(['panel', 'child:moderation'], [])).not.toBe(original);
});

it('clears a global selection only when the loaded page proves every result is excluded', () => {
  const selection = { mode: 'all' as const, excluded: ['0001', '0002'] };
  const rows = [{ key: '0001' }, { key: '0002' }];
  expect(normalizeSelection(selection, rows, 2)).toEqual({
    mode: 'ids',
    ids: [],
  });
  expect(normalizeSelection(selection, rows, 3)).toBe(selection);
  expect(normalizeSelection(selection, [], 0)).toBe(selection);
});
