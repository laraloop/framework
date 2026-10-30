import { expect, it } from 'vitest';
import { createElement } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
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
