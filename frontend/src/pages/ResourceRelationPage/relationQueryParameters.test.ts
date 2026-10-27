import { expect, test } from 'vitest';
import { relationQueryParameters } from './relationQueryParameters';
test('relation URLs keep only supported criteria and reset pagination on sort or size changes', () => {
  const current = { requestedSort: '-body', requestedPerPage: 25 };
  expect(relationQueryParameters(current, { page: 2 })).toEqual({
    sort: '-body',
    per_page: 25,
    page: 2,
  });
  expect(relationQueryParameters(current, { sort: 'body' })).toEqual({
    sort: 'body',
    per_page: 25,
  });
  expect(relationQueryParameters(current, { perPage: 10 })).toEqual({
    sort: '-body',
    per_page: 10,
  });
  expect(relationQueryParameters(current, { reset: true })).toEqual({});
  expect(
    relationQueryParameters(
      { requestedSort: null, requestedPerPage: null },
      { page: 1 },
    ),
  ).toEqual({});
});
