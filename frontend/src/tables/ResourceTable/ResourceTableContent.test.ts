import { expect, it } from 'vitest';
import { createElement } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { buildTableColumns } from '../buildTableColumns';
import type { ColumnData, CellProps } from '../types';
import { ResourceTableContent } from './ResourceTableContent';
import { RuntimeContext } from '../../bootstrap/context';
import { createRuntime } from '../../bootstrap/runtime';

it('renders a table with compiled core styles through the test transform', () => {
  const html = renderToStaticMarkup(
    createElement(
      RuntimeContext,
      { value: createRuntime() },
      createElement(ResourceTableContent, {
        table: {
          rowAction: null,
          columns: [
            {
              key: 'title',
              label: 'Title',
              type: 'text',
              props: {},
              sortable: false,
            },
          ],
          rows: [
            {
              key: '1',
              cells: { title: { text: 'Compiled table' } },
              actions: [],
            },
          ],
          pagination: { page: 1, perPage: 25, total: 1, pageSizeOptions: [25] },
        },
        emptyState: null,
        plugins: {},
      }),
    ),
  );
  expect(html).toContain('Compiled table');
  expect(html).toMatch(/class="[^"]+"/);
  expect(html).not.toContain('--table-sticky-background:');
});

it('keeps technical keys, sizing, sort metadata and extension cell props in the shared construction', () => {
  const columns: ColumnData[] = [
    {
      key: 'laraloop:actions',
      label: 'Host column',
      type: 'local',
      props: { suffix: '!' },
      sortable: true,
    },
  ];
  const Cell = ({ column, cell }: CellProps<string, { suffix: string }>) =>
    createElement('span', null, cell + column.props.suffix);
  const runtime = createRuntime((registry) =>
    registry.registerColumn('local', { cell: Cell }),
  );
  const built = buildTableColumns(columns, runtime.column);
  expect(built[0].key).toBe('data:laraloop:actions');
  expect(built[0].sortable).toEqual({ sortKey: 'laraloop:actions' });
  expect(built[0]).not.toHaveProperty('width');
  const row = { key: '1', cells: { 'laraloop:actions': 'Local' }, actions: [] };
  expect(renderToStaticMarkup(built[0].renderCell!(row))).toContain('Local!');
});
