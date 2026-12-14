import type { NavigationNode } from '../../packages/laraloop/frontend/src/navigation/types';
import { test, expect } from './fixtures';
import { TableViewOptions } from './pages/TableViewOptions';
import type {
  ColumnData,
  RowData,
} from '../../packages/laraloop/frontend/src/tables/types';

test.use({ seeder: 'ResourceActionsSeeder' });

test('persistent shell keeps collapse, current navigation and native content scroll through history', async ({
  page,
  indexPage,
  detailPage,
  formPage,
}) => {
  await page.setViewportSize({ width: 1280, height: 720 });
  await expect(indexPage.rows).toHaveCount(25);
  await indexPage.collapseSidebar();
  const expanded = page.getByRole('button', {
    name: 'Expand sidebar',
    exact: true,
  });
  await expect(expanded).toBeVisible();
  await expect(
    page.getByRole('link', { name: 'Posts', exact: true }),
  ).toHaveAttribute('aria-current', 'page');
  await expect(
    page.getByRole('link', { name: 'Posts', exact: true }).locator('svg'),
  ).toHaveCount(1);
  await expect(indexPage.content).toHaveCount(1);
  const headerY = (await page
    .getByRole('heading', { name: 'Posts', exact: true })
    .boundingBox())!.y;
  await indexPage.content.hover();
  await page.mouse.wheel(0, 600);
  await expect
    .poll(() => indexPage.content.evaluate((el) => el.scrollTop))
    .toBeGreaterThan(100);
  expect(await page.evaluate(() => window.scrollY)).toBe(0);
  expect(await page.getByRole('main').evaluate((el) => el.scrollTop)).toBe(0);
  expect(
    (await page
      .getByRole('heading', { name: 'Posts', exact: true })
      .boundingBox())!.y,
  ).toBe(headerY);
  const viewLink = indexPage
    .row('Action post 18')
    .getByRole('link', { name: 'View', exact: true });
  await viewLink.scrollIntoViewIfNeeded();
  const scroll = await indexPage.content.evaluate((el) => el.scrollTop);
  await indexPage.view('Action post 18');
  await expect(expanded).toBeVisible();
  await page.goBack();
  await expect(indexPage.rows).toHaveCount(25);
  await expect
    .poll(() => indexPage.content.evaluate((el) => el.scrollTop))
    .toBeCloseTo(scroll, 0);
  await page.goForward();
  await expect(detailPage.values.first()).toHaveText('Action post 18');
  await detailPage.edit();
  await expect(formPage.title).toHaveValue('Action post 18');
  await expect(expanded).toBeVisible();
  await detailPage.index();
  await expect(expanded).toBeVisible();
  await indexPage.navigate('Extended posts');
  await expect(
    page.getByRole('heading', { name: 'Extended posts', exact: true }),
  ).toBeVisible();
  await expect(
    page.getByRole('link', { name: 'Extended posts', exact: true }),
  ).toHaveAttribute('aria-current', 'page');
  await expect(expanded).toBeVisible();
  await page.setViewportSize({ width: 390, height: 844 });
  await page
    .getByRole('button', { name: 'Open navigation', exact: true })
    .press('Enter');
  await indexPage.navigate('Posts');
  await expect(
    page.getByRole('heading', { name: 'Posts', exact: true }),
  ).toBeVisible();
  await expect(page.getByRole('dialog')).toHaveCount(0);
  const heading = page.getByRole('heading', { name: 'Posts', exact: true });
  const titleBox = (await heading.boundingBox())!;
  const headerBox = (await indexPage.headerActions.boundingBox())!;
  expect(
    Math.abs(
      titleBox.y + titleBox.height / 2 - headerBox.y - headerBox.height / 2,
    ),
  ).toBeLessThan(2);
  expect(await heading.evaluate((el) => el.scrollWidth <= el.clientWidth)).toBe(
    true,
  );
  const searchBox = (await indexPage.simpleSearch.boundingBox())!;
  const tableBox = (await page.getByRole('table').boundingBox())!;
  expect(tableBox.y - searchBox.y - searchBox.height).toBeGreaterThanOrEqual(0);
  expect(tableBox.y - searchBox.y - searchBox.height).toBeLessThanOrEqual(24);
  await indexPage.select('Action post 01');
  // The 006 journey covers responsive overflow; this regression keeps shell and table integration.
  await expect(indexPage.selectionSummary).toBeVisible();
  await indexPage.selectAllResults();
  await indexPage.select('Action post 01', false);
  await indexPage.toolbar
    .getByRole('button', { name: 'Bulk actions', exact: true })
    .click();
  await expect(
    page.getByRole('menuitem', { name: 'Feature selected', exact: true }),
  ).toBeVisible();
  await page.getByRole('menu').press('Escape');
  await indexPage.clearSelection();
  await expect(indexPage.simpleSearch).toBeVisible();

  expect(
    await page.evaluate(
      () => document.documentElement.scrollWidth <= innerWidth,
    ),
  ).toBe(true);
});

test('view options remain local while criteria, sort, pagination and bulk commands keep their meaning', async ({
  page,
  indexPage,
}) => {
  await page.setViewportSize({ width: 1280, height: 800 });
  await expect(indexPage.rows).toHaveCount(25);
  const view = new TableViewOptions(page);
  // Sticky must not shift cells before scrolling, including the native selection column.
  await view.open();
  await view.sticky('Start', true);
  await view.sticky('End', true);
  await view.close();
  for (const width of [1280, 980]) {
    await page.setViewportSize({ width, height: 800 });
    await expect
      .poll(() =>
        page.locator('table').evaluate((table) => {
          const rows = [
            table.querySelector('thead tr')!,
            table.querySelector('tbody tr')!,
          ];
          return rows.every((row) => {
            const boxes = Array.from(row.children).map((cell) =>
              cell.getBoundingClientRect(),
            );
            return Math.abs(boxes[1].right - boxes[2].left) < 1;
          });
        }),
      )
      .toBe(true);
    const first = (await page
      .locator('th[data-column-key="data:title"]')
      .boundingBox())!;
    const last = (await page
      .locator('th[data-column-key="laraloop:actions"]')
      .boundingBox())!;
    const scroller = page.getByRole('group', { name: 'Table', exact: true });
    await scroller.hover();
    await page.mouse.wheel(450, 0);
    if (width === 980) {
      await expect.poll(() => scroller.evaluate((el) => el.scrollLeft)).toBe(0);
      expect(
        (await page.locator('th[data-column-key="data:title"]').boundingBox())!
          .x,
      ).toBeCloseTo(first.x, 0);
      expect(
        (await page
          .locator('th[data-column-key="laraloop:actions"]')
          .boundingBox())!.x,
      ).toBeCloseTo(last.x, 0);
    }
    await scroller.evaluate((el) => {
      el.scrollLeft = 0;
    });
  }
  await page.setViewportSize({ width: 1280, height: 800 });
  await view.open();
  await view.sticky('Start', false);
  await view.sticky('End', false);
  await view.close();
  const originalURL = page.url();
  const visits: string[] = [];
  const recordVisit = (request: { url(): string }) => {
    if (request.url().includes('/admin/')) visits.push(request.url());
  };
  page.on('request', recordVisit);
  await view.open();
  await view.section('Columns');
  await expect(view.surface.getByRole('checkbox')).toHaveCount(4);
  await expect(
    view.surface.getByRole('button', { name: 'Move Title up', exact: true }),
  ).toBeDisabled();
  await expect(
    view.surface.getByRole('button', {
      name: 'Move Featured down',
      exact: true,
    }),
  ).toBeDisabled();
  await view.visible('Status', false);
  await view.visible('Title', false);
  await view.visible('Title', true);
  await view.visible('Published on', false);
  await view.visible('Featured', false);
  await expect(view.column('Title')).toBeChecked();
  await expect(view.column('Title')).toBeDisabled();
  await view.sticky('Start', true);
  await expect(view.column('End column')).toBeEnabled();
  await view.visible('Published on', true);
  await view.visible('Featured', true);
  await view.move('Published on', 'up');
  await view.density('Compact');
  await view.sticky('End', true);
  await view.close();
  expect(page.url()).toBe(originalURL);
  expect(visits).toEqual([]);
  page.off('request', recordVisit);
  await expect(page.getByRole('columnheader')).toHaveText(
    ['Select all rows', 'Published on', 'Title', 'Featured', ''],
    { useInnerText: true },
  );
  await expect(indexPage.row('Action post 02').getByRole('cell')).toHaveText([
    /Select #\d+/,
    '22 October 2026',
    'Action post 02',
    'No',
    'Edit',
  ]);
  await expect(
    page.locator('th[data-column-key="data:published_on"]'),
  ).toHaveCSS('position', 'sticky');
  await expect(page.locator('th[data-column-key="__xds_selection"]')).toHaveCSS(
    'position',
    'sticky',
  );
  await expect(
    page.locator('th[data-column-key="laraloop:actions"]'),
  ).toHaveCSS('position', 'sticky');
  await expect(
    page.locator('th[data-column-key="data:is_featured"]'),
  ).not.toHaveCSS('position', 'sticky');
  await expect(page.getByRole('columnheader').first()).toHaveAttribute(
    'data-density',
    'compact',
  );
  await indexPage.addFilter('Action post');
  await expect.poll(() => indexPage.criteria().length).toBe(1);
  await indexPage.next();
  await expect(indexPage.rows).toHaveCount(6);
  await expect(page.getByRole('columnheader')).toHaveText(
    ['Select all rows', 'Published on', 'Title', 'Featured', ''],
    { useInnerText: true },
  );
  await indexPage.select('Action post 30');
  await expect(
    page.getByRole('button', { name: 'View options', exact: true }),
  ).toHaveCount(0);
  await page
    .getByRole('button', {
      name: 'Title',
      exact: true,
    })
    .click();
  await expect(indexPage.selectionSummary).toBeVisible();
  await expect
    .poll(() => new URL(page.url()).searchParams.get('sort'))
    .toBe('-title');
  await indexPage.selectAllResults();
  const excludedKey = (await indexPage
    .row('Action post 31')
    .getByRole('link', { name: 'View', exact: true })
    .getAttribute('href'))!
    .split('/')
    .pop();
  await indexPage.select('Action post 31', false);
  const submit = page.waitForRequest(
    (request) =>
      request.method() === 'POST' &&
      request.url().includes('/_actions/feature-selected'),
  );
  await indexPage.bulkAction('Feature selected');
  const payload = (await submit).postDataJSON();
  expect(payload.target.selection).toMatchObject({
    mode: 'all',
    excluded: [excludedKey],
  });
  expect(payload.origin.query.sort).toBe('-title');
  expect(JSON.parse(payload.origin.query.filters)[0].value.value).toBe(
    'Action post',
  );
  expect(Object.keys(payload).sort()).toEqual(['data', 'origin', 'target']);
  await expect(indexPage.searchField).toBeVisible();
  await expect(
    indexPage
      .row('Action post 30')
      .getByRole('cell', { name: 'Yes', exact: true }),
  ).toBeVisible();
  await expect(
    indexPage
      .row('Action post 31')
      .getByRole('cell', { name: 'No', exact: true }),
  ).toBeVisible();
  await expect(page.getByRole('columnheader').first()).toHaveAttribute(
    'data-density',
    'compact',
  );
  await view.open();
  await view.section('Columns');
  await expect(view.column('Status')).not.toBeChecked();
  await view.close();
  await page.setViewportSize({ width: 390, height: 844 });
  await view.open();
  // Resizing does not turn this fine-pointer context into a touch device.
  await expect(view.surface.locator('.astryx-bottom-sheet')).toHaveCount(0);
  await expect(view.surface.getByRole('tablist')).toBeVisible();
  await view.section('Sticky columns');
  await expect(view.column('Start column')).toBeDisabled();
  await expect(view.column('Start column')).not.toBeChecked();
  await expect(view.column('End column')).toBeEnabled();
  await expect(
    page.locator('th[data-column-key="data:published_on"]'),
  ).not.toHaveCSS('position', 'sticky');
  await page.screenshot({
    path: test.info().outputPath('ui-consolidation-mobile.png'),
  });
  await view.close();
  await expect(view.surface).toBeHidden();
  await expect(
    page.getByRole('button', { name: 'View options', exact: true }),
  ).toBeFocused();
  await view.open();
  await view.section('Columns');
  await expect(view.column('Status')).not.toBeChecked();
  await view.close();
  await expect(view.surface).toBeHidden();
  await page.setViewportSize({ width: 1280, height: 800 });
  await expect(
    page.locator('th[data-column-key="data:published_on"]'),
  ).toHaveCSS('position', 'sticky');
  await indexPage.navigate('Extended posts');
  await expect(page.getByRole('columnheader')).toHaveText(
    ['Select all rows', 'Title', 'Status', 'Published on', 'Featured', ''],
    { useInnerText: true },
  );
  await expect(page.getByRole('columnheader').first()).toHaveAttribute(
    'data-density',
    'balanced',
  );
  await expect(page.locator('th[data-column-key="data:title"]')).not.toHaveCSS(
    'position',
    'sticky',
  );
});

test('frontend column adapter renders colliding public names and omits absent row commands', async ({
  page,
  indexPage,
}) => {
  // DTO fixture exercises frontend composition only; policy/query contracts are covered in PHP.
  await page.route('**/admin/posts?**', async (route) => {
    const response = await route.fetch();
    const data = await response.json();
    data.props.resource.label = 'Posts '.repeat(40);
    data.props.panel.navigation = data.props.panel.navigation.map(
      (node: NavigationNode) =>
        node.kind === 'section'
          ? {
              ...node,
              items: node.items.map((item) => ({ ...item, icon: null })),
            }
          : { ...node, icon: null },
    );
    data.props.table.columns = data.props.table.columns.map(
      (column: ColumnData) => ({
        ...column,
        key:
          column.key === 'title'
            ? '_actions'
            : column.key === 'status'
              ? '__xds_selection'
              : column.key,
      }),
    );
    data.props.table.rows = data.props.table.rows.map((row: RowData) => ({
      ...row,
      actions: [],
      cells: {
        ...row.cells,
        _actions: row.cells.title,
        __xds_selection: row.cells.status,
      },
    }));
    data.props.tableQuery.effectiveSort.key = '_actions';
    await route.fulfill({ response, json: data });
  });
  await indexPage.addFilter('Action post');
  await expect(indexPage.rows).toHaveCount(25);
  await expect(
    page.locator('th[data-column-key="laraloop:actions"]'),
  ).toHaveCount(0);
  await indexPage.collapseSidebar();
  await expect(
    page.getByRole('link', { name: 'Posts', exact: true }),
  ).toBeVisible();
  await expect(
    page.getByRole('link', { name: 'Posts', exact: true }),
  ).toHaveAttribute('aria-current', 'page');
  const title = page.getByRole('columnheader', { name: 'Title', exact: true });
  await expect(title).toHaveAttribute('data-column-key', 'data:_actions');
  await expect(title).toHaveAttribute('aria-sort', 'ascending');
  const status = page.getByRole('columnheader', {
    name: 'Status',
    exact: true,
  });
  await expect(status).toHaveAttribute(
    'data-column-key',
    'data:__xds_selection',
  );
  await expect(status).toHaveText('Status');
  await expect((await indexPage.column('Title')).first()).toHaveText(
    'Action post 01',
  );
  await page.setViewportSize({ width: 1280, height: 800 });
  await indexPage.select('Action post 01');
  await expect(indexPage.selectionSummary).toBeVisible();
  await indexPage.clearSelection();
  const view = new TableViewOptions(page);
  await view.open();
  await view.section('Sticky columns');
  await expect(view.column('End column')).toBeDisabled();
  await view.visible('Status', false);
  await view.move('Title', 'down');
  await view.close();
  await expect((await indexPage.column('Title')).first()).toHaveText(
    'Action post 01',
  );
  await expect(page.getByRole('columnheader')).toHaveCount(4); // Checkbox + three data columns.
  await page.unrouteAll({ behavior: 'wait' });
  await page
    .getByRole('link', { name: 'Extended posts', exact: true })
    .press('Enter');
  await expect(
    page.getByRole('heading', { name: 'Extended posts', exact: true }),
  ).toBeVisible();
});

test('row action placement stays consistent with mixed, labelled and icon-only configuration', async ({
  page,
  indexPage,
}) => {
  const primary = indexPage.headerActions.getByRole('link', {
    name: 'Create',
    exact: true,
  });
  const secondary = indexPage.headerActions.getByRole('button', {
    name: 'Actions',
    exact: true,
  });
  await expect(primary).toBeVisible();
  await expect(secondary).toBeVisible();
  const primaryBox = (await primary.boundingBox())!;
  const secondaryBox = (await secondary.boundingBox())!;
  expect(
    Math.abs(
      primaryBox.y +
        primaryBox.height / 2 -
        secondaryBox.y -
        secondaryBox.height / 2,
    ),
  ).toBeLessThan(2);
  let presentation: 'mixed' | 'label' | 'icon' = 'mixed';
  // Only presentation changes: the real server still supplies records, commands and denials.
  await page.route('**/admin/posts?**', async (route) => {
    const response = await route.fetch();
    const data = await response.json();
    data.props.table.rows = data.props.table.rows.map((row: RowData) => ({
      ...row,
      actions: row.actions.map((action) => ({
        ...action,
        iconOnly:
          presentation === 'mixed' ? action.iconOnly : presentation === 'icon',
        icon: presentation === 'icon' ? 'moreHorizontal' : action.icon,
      })),
    }));
    await route.fulfill({ response, json: data });
  });
  for (const mode of ['mixed', 'label', 'icon'] as const) {
    presentation = mode;
    const updated = page.waitForResponse(
      (response) =>
        response.url().includes('/admin/posts?') &&
        response.request().headers()['x-inertia'] === 'true',
    );
    await page.getByRole('button', { name: 'Title', exact: true }).click();
    await updated;
    const row = indexPage.rows.first();
    const cell = row.getByRole('cell').last();
    await expect(
      cell.getByRole('link', { name: 'View', exact: true }),
    ).toHaveText(mode === 'label' ? 'View' : '');
    const more = cell.getByRole('button', {
      name: 'More actions',
      exact: true,
    });
    await expect(more).toBeVisible();
    await expect
      .poll(() =>
        cell.evaluate((element) => {
          const bounds = element.getBoundingClientRect();
          const commands = Array.from(
            element.querySelectorAll('a, button'),
          ).filter((button) => !button.closest('[inert]'));
          const boxes = commands.map((button) =>
            button.getBoundingClientRect(),
          );
          const centers = boxes.map((box) => box.top + box.height / 2);
          const contentEnd =
            bounds.right - parseFloat(getComputedStyle(element).paddingRight);
          const aligned =
            Math.abs(Math.max(...boxes.map((box) => box.right)) - contentEnd) <
              1 && Math.max(...centers) - Math.min(...centers) < 1;
          return (
            aligned &&
            commands.every((button) => {
              const box = button.getBoundingClientRect();
              const labels = Array.from(button.querySelectorAll('span')).filter(
                (span) =>
                  span.children.length === 0 &&
                  span.textContent?.trim() &&
                  span.clientWidth > 0,
              );
              return (
                box.left >= bounds.left &&
                box.right <= bounds.right &&
                labels.every(
                  (label) => label.scrollWidth <= label.clientWidth + 1,
                )
              );
            })
          );
        }),
      )
      .toBe(true);
    const hidden: string[] = [];
    for (const label of ['View', 'Edit', 'Feature', 'Publish']) {
      const command = cell
        .getByRole('button', { name: label, exact: true })
        .or(cell.getByRole('link', { name: label, exact: true }));
      if (!(await command.isVisible())) hidden.push(label);
    }
    {
      expect(hidden.length).toBeGreaterThan(0);
      await more.click();
      const menu = page.getByRole('menu');
      await expect(menu.getByRole('menuitem')).toHaveCount(hidden.length);
      for (const label of hidden)
        await expect(
          menu.getByRole('menuitem', { name: label, exact: true }),
        ).toBeVisible();
      await menu.press('Escape');
    }
  }
});

for (const width of [800, 900, 390]) {
  test(`bulk commands wrap within the available width at ${width}px`, async ({
    page,
    indexPage,
  }) => {
    await page.setViewportSize({ width, height: 900 });
    if (width > 768)
      await expect(
        page.getByRole('button', { name: 'Collapse sidebar', exact: true }),
      ).toBeVisible();
    await indexPage.select('Action post 01');
    const toolbar = indexPage.toolbar;
    if (width > 768) {
      await expect(
        toolbar.getByRole('button', { name: 'Bulk actions', exact: true }),
      ).toHaveCount(0);
      for (const label of [
        'Publish selected',
        'Publish all selected',
        'Unpublish selected',
        'Feature selected',
      ]) {
        await expect(
          toolbar.getByRole('button', { name: label, exact: true }),
        ).toHaveText(label);
      }
      const top = (await toolbar
        .getByRole('button', { name: 'Publish selected', exact: true })
        .boundingBox())!.y;
      const bottom = (await toolbar
        .getByRole('button', { name: 'Feature selected', exact: true })
        .boundingBox())!.y;
      expect(bottom).toBeGreaterThanOrEqual(top);
      if (width === 800) expect(bottom).toBeGreaterThan(top);
    } else {
      await expect(
        toolbar.getByRole('button', { name: 'Bulk actions', exact: true }),
      ).toBeVisible();
      await expect(
        toolbar.getByRole('button', { name: 'Feature selected', exact: true }),
      ).toHaveCount(0);
    }
    await expect
      .poll(() =>
        toolbar.evaluate((el) => {
          const bounds = el.getBoundingClientRect();
          return (
            [...el.querySelectorAll('button')].every((button) => {
              const box = button.getBoundingClientRect();
              return (
                box.left >= bounds.left &&
                box.right <= bounds.right + 1 &&
                box.bottom <= bounds.bottom + 1
              );
            }) && el.scrollWidth <= el.clientWidth + 1
          );
        }),
      )
      .toBe(true);
  });
}

test.describe('compact touch controls', () => {
  test.use({ hasTouch: true, viewport: { width: 390, height: 844 } });

  test('Clear filters accepts a touch tap', async ({ page, indexPage }) => {
    await indexPage.simpleSearch.fill('Nothing matches');
    await indexPage.simpleSearch.press('Enter');
    await expect(indexPage.emptyState).toContainText('No results');
    await indexPage.emptyState
      .getByRole('button', { name: 'Clear filters', exact: true })
      .tap();
    await expect(indexPage.rows).toHaveCount(25);
    await expect.poll(() => indexPage.criteria()).toEqual([]);
    await expect(
      page.getByRole('checkbox', { name: 'Select all rows', exact: true }),
    ).not.toBeChecked();
  });

  test('BottomSheet keeps its header, close button and drag dismissal', async ({
    page,
  }) => {
    const view = new TableViewOptions(page);
    await view.open();
    await expect(
      view.surface.getByRole('heading', { name: 'View options', level: 3 }),
    ).toBeVisible();
    const close = view.surface.getByRole('button', {
      name: 'Close',
      exact: true,
    });
    await expect(close).toHaveCount(1);
    const sheet = view.surface.locator('.astryx-bottom-sheet');
    const last = view.surface.getByRole('button', { name: 'Move Featured up' });
    // The sheet extends below the viewport even in its collapsed state.
    await last.tap({ trial: true });
    const height = page.viewportSize()!.height;
    expect(height - (await sheet.boundingBox())!.y).toBeLessThan(height / 2);
    await expect(last).toBeInViewport({ ratio: 1 });
    await expect(close).toBeInViewport({ ratio: 1 });
    await close.click();
    await expect(view.surface).toBeHidden();
    await expect(
      page.getByRole('button', { name: 'View options', exact: true }),
    ).toBeFocused();
    await view.open();
    const handle = view.surface
      .locator('.astryx-bottom-sheet > div[aria-hidden="true"]')
      .first();
    // Wait for the entering sheet's handle to be actionable before dragging it.
    await handle.hover();
    const box = (await handle.boundingBox())!;
    await page.mouse.down();
    await page.mouse.move(box.x + box.width / 2, 835, { steps: 12 });
    await page.mouse.up();
    await expect(view.surface).toBeHidden();
  });
});
