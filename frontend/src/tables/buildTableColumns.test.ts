import { expect, it } from 'vitest';
import { pixel, proportional } from '@astryxdesign/core/Table';
import { buildTableColumns } from './buildTableColumns';
import type { ColumnData } from './types';

it('uses native default, proportional minimum and fixed pixel sizing in every consumer', () => {
  const base: ColumnData = {
    key: 'title',
    type: 'text',
    label: 'Title',
    props: {},
    sortable: true,
  };
  const columns = buildTableColumns(
    [
      base,
      { ...base, minWidth: 180 },
      { ...base, width: 240 },
      { ...base, width: 240, minWidth: 120 },
    ],
    () => () => null,
  );
  expect(columns[0]).not.toHaveProperty('width');
  expect(columns[1].width).toEqual(proportional(1, { minWidth: 180 }));
  expect(columns[2].width).toEqual(pixel(240));
  expect(columns[3].width).toEqual(pixel(240));
  expect(columns[0].sortable).toEqual({ sortKey: 'title' });
});
