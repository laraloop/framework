import { expect, it } from 'vitest';
import { detailGroups } from './detailGroups';
import type { DetailNode } from './types';
it('groups only consecutive entries while preserving container order and their children', () => {
  const entry = (key: string): DetailNode => ({
    kind: 'entry',
    key,
    type: 'text',
    label: key,
    props: {},
    content: {},
  });
  const grid: DetailNode = {
    kind: 'grid',
    columns: 2,
    schema: [entry('c'), entry('d')],
  };
  const nodes = [entry('a'), entry('b'), grid, entry('e')];
  expect(detailGroups(nodes)).toEqual([
    { kind: 'entries', entries: nodes.slice(0, 2) },
    grid,
    { kind: 'entries', entries: [nodes[3]] },
  ]);
  expect(grid.schema).toHaveLength(2);
  expect(detailGroups([])).toEqual([]);
});
