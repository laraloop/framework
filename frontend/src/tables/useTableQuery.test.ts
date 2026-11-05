import { beforeEach, expect, test, vi } from 'vitest';
import { useTableQuery } from './useTableQuery';
import type { TableQueryData } from '../filters/types';
const harness = vi.hoisted(() => ({
  ref: { current: null as unknown },
  effects: [] as (() => () => void)[],
  get: vi.fn(),
}));
vi.mock('react', () => ({
  useState: (value: unknown) => [value, vi.fn()],
  useRef: () => harness.ref,
  useLayoutEffect: (effect: () => () => void) => harness.effects.push(effect),
}));
vi.mock('@inertiajs/react', () => ({ router: { get: harness.get } }));
const query: TableQueryData = {
  config: { name: 'Search', fields: [] },
  filters: [],
  requestedSort: 'title',
  requestedPerPage: 25,
  effectiveSort: null,
  valid: true,
  errors: [],
};
const first = {
  field: 'status',
  operator: 'is',
  value: { type: 'enum' as const, value: 'draft' },
};
const second = {
  field: 'featured',
  operator: 'is',
  value: { type: 'enum' as const, value: '1' },
};
beforeEach(() => {
  harness.ref.current = null;
  harness.effects.length = 0;
  harness.get.mockClear();
});
test('native cumulative lists produce one final visit, preserving sort and page size', async () => {
  const table = useTableQuery({ query, url: '/posts', blocked: false });
  table.visit({ filters: [first] });
  table.visit({ filters: [first, second] });
  expect(harness.get).not.toHaveBeenCalled();
  await Promise.resolve();
  expect(harness.get).toHaveBeenCalledTimes(1);
  expect(harness.get).toHaveBeenLastCalledWith(
    '/posts',
    {
      filters: JSON.stringify([first, second]),
      sort: 'title',
      per_page: 25,
    },
    expect.objectContaining({ preserveScroll: true, preserveState: true }),
  );
  // A later native confirmation is a separate visit, not a timed debounce.
  table.visit({ filters: [second] });
  await Promise.resolve();
  expect(harness.get).toHaveBeenCalledTimes(2);
  expect(harness.get.mock.calls[1][1].filters).toBe(JSON.stringify([second]));
});
test('synchronous criteria of different kinds compose and reset clears them', async () => {
  const table = useTableQuery({ query, url: '/posts', blocked: false });
  table.visit({ filters: [first] });
  table.visit({ sort: '-title' });
  table.visit({ perPage: 50 });
  await Promise.resolve();
  expect(harness.get.mock.calls[0][1]).toEqual({
    filters: JSON.stringify([first]),
    sort: '-title',
    per_page: 50,
  });
  table.visit({ reset: true });
  await Promise.resolve();
  expect(harness.get.mock.calls[1][1]).toEqual({});
});
test('unmount or changed server context cancels pending work without cancelling the new context', async () => {
  const table = useTableQuery({ query, url: '/posts', blocked: false });
  const cleanup = harness.effects.shift()!();
  table.visit({ filters: [first] });
  cleanup();
  await Promise.resolve();
  expect(harness.get).not.toHaveBeenCalled();
  const next = useTableQuery({
    query: { ...query, requestedSort: null },
    url: '/parents/2/comments',
    blocked: false,
  });
  next.visit({ filters: [second] });
  await Promise.resolve();
  expect(harness.get).toHaveBeenCalledTimes(1);
  expect(harness.get.mock.calls[0].slice(0, 2)).toEqual([
    '/parents/2/comments',
    { filters: JSON.stringify([second]), per_page: 25 },
  ]);
});
test('processing prevents submission', async () => {
  useTableQuery({ query, url: '/posts', blocked: true }).visit({
    filters: [first],
  });
  await Promise.resolve();
  expect(harness.get).not.toHaveBeenCalled();
});
