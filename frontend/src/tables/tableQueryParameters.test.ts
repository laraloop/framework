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

it('keeps explicit page size across list visits, resets page on size change and removes size on reset', () => {
  const query = { filters, requestedSort: '-title', requestedPerPage: 50 };
  const base = {
    filters: JSON.stringify(filters),
    sort: '-title',
    per_page: 50,
  };
  expect(tableQueryParameters(query, { page: 3 })).toEqual({
    ...base,
    page: 3,
  });
  expect(tableQueryParameters(query, { perPage: 10 })).toEqual({
    ...base,
    per_page: 10,
  });
  expect(tableQueryParameters(query, { sort: 'title' })).toEqual({
    ...base,
    sort: 'title',
  });
  expect(tableQueryParameters(query, { filters: [] })).toEqual({
    sort: '-title',
    per_page: 50,
  });
  expect(tableQueryParameters(query, { reset: true })).toEqual({});
});
