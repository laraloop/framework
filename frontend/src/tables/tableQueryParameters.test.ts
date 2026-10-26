import { expect, it } from 'vitest';
import { tableQueryParameters } from './tableQueryParameters';
import type { PowerSearchFilter } from '@astryxdesign/core/PowerSearch';
const filters: PowerSearchFilter[] = [
  { field: 'status', operator: 'is', value: { type: 'enum', value: 'draft' } },
];
it('preserves criteria across pagination, resets page for changes and never writes the server default as a requested sort', () => {
  expect(
    tableQueryParameters({ filters, requestedSort: '-title' }, { page: 3 }),
  ).toEqual({ filters: JSON.stringify(filters), sort: '-title', page: 3 });
  expect(
    tableQueryParameters({ filters, requestedSort: '-title' }, { filters: [] }),
  ).toEqual({ sort: '-title' });
  expect(
    tableQueryParameters({ filters, requestedSort: null }, { sort: 'title' }),
  ).toEqual({ filters: JSON.stringify(filters), sort: 'title' });
  expect(
    tableQueryParameters({ filters, requestedSort: null }, { page: 1 }),
  ).toEqual({ filters: JSON.stringify(filters) });
  expect(
    tableQueryParameters({ filters, requestedSort: '-title' }, { reset: true }),
  ).toEqual({});
});

it('serializes selected views with explicit criteria and preserves only their intended pagination', () => {
  const selection = { mode: 'ids' as const, ids: ['one', 'two'] };
  const query = { filters: [], requestedSort: null };
  expect(tableQueryParameters(query, { selection })).toEqual({
    filters: '[]',
    selection: JSON.stringify(selection),
  });
  expect(tableQueryParameters(query, { page: 2 }, selection)).toEqual({
    filters: '[]',
    selection: JSON.stringify(selection),
    page: 2,
  });
  expect(tableQueryParameters(query, { sort: '-title' }, selection)).toEqual({
    filters: '[]',
    selection: JSON.stringify(selection),
    sort: '-title',
  });
  expect(tableQueryParameters(query, { selection: null }, selection)).toEqual(
    {},
  );
  expect(
    tableQueryParameters(
      query,
      { selection: { mode: 'ids', ids: [] } },
      selection,
    ),
  ).toEqual({
    filters: '[]',
    selection: JSON.stringify({ mode: 'ids', ids: [] }),
  });
});
