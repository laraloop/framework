import { expect, it } from 'vitest';
import {
  datasetKey,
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
  const all = selectKeys(
    { mode: 'all', included: [], excluded: [] },
    ['1', '2'],
    false,
  );
  expect(all).toEqual({ mode: 'all', included: [], excluded: ['1', '2'] });
  expect(isSelected(all, '3')).toBe(true);
  expect(selectKeys(all, ['2'], true)).toEqual({
    mode: 'all',
    included: [],
    excluded: ['1'],
  });
  expect(selectionActive({ mode: 'ids', ids: [] })).toBe(false);
  expect(selectionActive({ mode: 'all', included: [], excluded: [] })).toBe(
    true,
  );
});
it('identifies the confirmed dataset without object identity, sort or pagination', () => {
  const filters = [{ field: 'status', value: 'draft' }];
  expect(datasetKey('p', 'r', filters)).toBe(
    datasetKey('p', 'r', structuredClone(filters)),
  );
  expect(datasetKey('p', 'r', filters)).not.toBe(
    datasetKey('p', 'other', filters),
  );
  expect(datasetKey('p', 'r', filters)).not.toBe(datasetKey('p', 'r', []));
});

it('excludes preserved IDs without losing the original union and avoids double-counting them', () => {
  const selection = {
    mode: 'all' as const,
    included: ['1', '2'],
    excluded: [],
  };
  const excluded = selectKeys(selection, ['1', '3'], false);
  expect(excluded).toEqual({ ...selection, excluded: ['1', '3'] });
  expect(isSelected(excluded, '1')).toBe(false);
  expect(isSelected(excluded, '2')).toBe(true);
  expect(selectKeys(excluded, ['1'], true)).toEqual({
    ...selection,
    excluded: ['3'],
  });
  const ui = {
    selected: ':count selected',
    allSelected: 'All results selected',
    allAndPreviousSelected: 'All results and previous selection',
    excluded: ':count excluded',
  };
  expect(selectionSummary(excluded, ui)).toBe(
    'All results and previous selection · 2 excluded',
  );
  expect(selectionSummary({ ...selection, included: [] }, ui)).toBe(
    'All results selected',
  );
});
