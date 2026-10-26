import { expect, it } from 'vitest';
import { tableQueryParameters } from './tableQueryParameters';
import type { PowerSearchFilter } from '@astryxdesign/core/PowerSearch';
const filters: PowerSearchFilter[] = [
  { field: 'status', operator: 'is', value: { type: 'enum', value: 'draft' } },
];
it('preserves criteria across pagination, resets page for changes and never writes the server default as a requested sort', () => {
  expect(
    tableQueryParameters(
      { filters, requestedPerPage: null, requestedSort: '-title' },
      { page: 3 },
    ),
  ).toEqual({ filters: JSON.stringify(filters), sort: '-title', page: 3 });
  expect(
    tableQueryParameters(
      { filters, requestedPerPage: null, requestedSort: '-title' },
      { filters: [] },
    ),
  ).toEqual({ sort: '-title' });
  expect(
    tableQueryParameters(
      { filters, requestedPerPage: null, requestedSort: null },
      { sort: 'title' },
    ),
  ).toEqual({ filters: JSON.stringify(filters), sort: 'title' });
  expect(
    tableQueryParameters(
      { filters, requestedPerPage: null, requestedSort: null },
      { page: 1 },
    ),
  ).toEqual({ filters: JSON.stringify(filters) });
  expect(
    tableQueryParameters(
      { filters, requestedPerPage: null, requestedSort: '-title' },
      { reset: true },
    ),
  ).toEqual({});
});

it('serializes selected views with explicit criteria and preserves only their intended pagination', () => {
  const selection = { mode: 'ids' as const, ids: ['one', 'two'] };
  const query = { filters: [], requestedPerPage: null, requestedSort: null };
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

it('keeps explicit page size across visits and selected views, resets page on size change and removes size on reset', () => {
  const query = { filters, requestedSort: '-title', requestedPerPage: 50 };
  const selection = { mode: 'all' as const, included: ['7'], excluded: ['9'] };
  const base = {
    filters: JSON.stringify(filters),
    sort: '-title',
    per_page: 50,
    selection: JSON.stringify(selection),
  };
  expect(tableQueryParameters(query, { page: 3 }, selection)).toEqual({
    ...base,
    page: 3,
  });
  expect(tableQueryParameters(query, { perPage: 10 }, selection)).toEqual({
    ...base,
    per_page: 10,
  });
  expect(tableQueryParameters(query, { sort: 'title' }, selection)).toEqual({
    ...base,
    sort: 'title',
  });
  expect(tableQueryParameters(query, { filters: [] }, selection)).toEqual({
    ...base,
    filters: '[]',
  });
  expect(tableQueryParameters(query, { selection }, null)).toEqual(base);
  expect(tableQueryParameters(query, { reset: true }, selection)).toEqual({});
});
