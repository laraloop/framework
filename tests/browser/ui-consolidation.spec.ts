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
  await expect(indexPage.rows).toHaveCount(20);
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
  await expect(indexPage.rows).toHaveCount(20);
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
    .click();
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
  const searchBox = (await indexPage.search.boundingBox())!;
  const tableBox = (await page.getByRole('table').boundingBox())!;
  expect(tableBox.y - searchBox.y - searchBox.height).toBeLessThanOrEqual(16);
  await indexPage.select('Action post 01');
  // A single compact row keeps the overflow trigger usable beside selection controls.
  for (const width of [390, 320]) {
    await page.setViewportSize({ width, height: 844 });
    await expect
      .poll(async () => {
        const band = (await indexPage.toolbar.boundingBox())!;
        const more = indexPage.toolbar.getByRole('button', {
          name: 'Actions',
          exact: true,
        });
        const button = await more.boundingBox();
        const clear = (await indexPage.toolbar
          .getByRole('button', { name: 'Unselect all', exact: true })
          .boundingBox())!;
        const summary = (await indexPage.toolbar
          .getByText('1 selected', { exact: true })
          .boundingBox())!;
        return Boolean(
          button &&
          button.x >= band.x &&
          button.x + button.width <= summary.x &&
          Math.abs(button.y - clear.y) < 2 &&
          clear.x + clear.width <= band.x + band.width,
        );
      })
      .toBe(true);
    const band = (await indexPage.toolbar.boundingBox())!;
    expect((await page.getByRole('table').boundingBox())!.y).toBeCloseTo(
      band.y + band.height,
      0,
    );
    await indexPage.toolbar
      .getByRole('button', { name: 'Actions', exact: true })
      .press('Enter');
    await expect(
      page.getByRole('menuitem', { name: 'Publish selected', exact: true }),
    ).toBeFocused();
    await page.getByRole('menu').press('Escape');
  }
  await expect(
    indexPage.toolbar.getByRole('button', {
      name: 'Unselect all',
      exact: true,
    }),
  ).toHaveText('');
  await expect(
    indexPage.toolbar.getByText('1 selected', { exact: true }),
  ).toHaveAttribute('data-color', 'secondary');
  await indexPage.selectAllResults();
  await indexPage.select('Action post 01', false);
  await indexPage.toolbar
    .getByRole('button', { name: 'Actions', exact: true })
    .click();
  await expect(
    page.getByRole('menuitem', { name: 'Feature selected', exact: true }),
  ).toBeVisible();
  await page.getByRole('menu').press('Escape');
  await indexPage.clearSelection();
  await expect(indexPage.search).toBeVisible();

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
  await expect(indexPage.rows).toHaveCount(20);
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
      await expect
        .poll(() => scroller.evaluate((el) => el.scrollLeft))
        .toBeGreaterThan(0);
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
  await expect(page.getByRole('columnheader')).toHaveText([
    'Select all rows',
    'Published on',
    'Title',
    'Featured',
    '',
  ]);
  await expect(indexPage.row('Action post 02').getByRole('cell')).toHaveText([
    /Select #\d+/,
    '22 October 2026',
    'Action post 02',
    'No',
    /Edit/,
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
  await expect(page.getByRole('columnheader')).toHaveText([
    'Select all rows',
    'Published on',
    'Title',
    'Featured',
    '',
  ]);
  await indexPage.select('Action post 25');
  await expect(
    page.getByRole('button', { name: 'View options', exact: true }),
  ).toHaveCount(0);
  await page
    .getByRole('button', {
      name: 'Sort by Title, sorted ascending',
      exact: true,
    })
    .click();
  await expect(page.getByText('1 selected', { exact: true })).toBeVisible();
  await expect
    .poll(() => new URL(page.url()).searchParams.get('sort'))
    .toBe('-title');
  await page.getByRole('button', { name: 'Select all', exact: true }).click();
  const excludedKey = (await indexPage
    .row('Action post 26')
    .getByRole('link', { name: 'View', exact: true })
    .getAttribute('href'))!
    .split('/')
    .pop();
  await indexPage.select('Action post 26', false);
  const submit = page.waitForRequest(
    (request) =>
      request.method() === 'POST' &&
      request.url().includes('/_actions/feature-selected'),
  );
  await indexPage.bulkAction('Feature selected');
  const payload = (await submit).postDataJSON();
  expect(payload.target.selection).toEqual({
    mode: 'all',
    excluded: [excludedKey],
  });
  expect(payload.origin.query.sort).toBe('-title');
  expect(JSON.parse(payload.origin.query.filters)[0].value.value).toBe(
    'Action post',
  );
  expect(Object.keys(payload).sort()).toEqual(['data', 'origin', 'target']);
  await expect(indexPage.search).toBeVisible();
  await expect(
    indexPage
      .row('Action post 25')
      .getByRole('cell', { name: 'Yes', exact: true }),
  ).toBeVisible();
  await expect(
    indexPage
      .row('Action post 26')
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
  await view.section('Sticky columns');
  await expect(view.column('Start column')).toBeDisabled();
  await expect(view.column('Start column')).not.toBeChecked();
  await expect(view.column('End column')).toBeDisabled();
  await expect(
    page.locator('th[data-column-key="data:published_on"]'),
  ).not.toHaveCSS('position', 'sticky');
  await page.screenshot({
    path: 'apps/playground/storage/app/ui-consolidation-mobile.png',
  });
  await view.close();
  await page.setViewportSize({ width: 1280, height: 800 });
  await expect(
    page.locator('th[data-column-key="data:published_on"]'),
  ).toHaveCSS('position', 'sticky');
  await indexPage.navigate('Extended posts');
  await expect(page.getByRole('columnheader')).toHaveText([
    'Select all rows',
    'Title',
    'Status',
    'Published on',
    'Featured',
    '',
  ]);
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
      (item: { icon: string | null }) => ({ ...item, icon: null }),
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
  await expect(indexPage.rows).toHaveCount(20);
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
  await expect(
    page.locator('th[data-column-key="data:_actions"]'),
  ).toHaveAttribute('aria-sort', 'ascending');
  await expect(
    page.locator('th[data-column-key="data:__xds_selection"]'),
  ).toHaveText('Status');
  await expect((await indexPage.column('Title')).first()).toHaveText(
    'Action post 01',
  );
  for (const width of [1280, 390, 320]) {
    await page.setViewportSize({ width, height: 844 });
    const trigger = indexPage.headerActions.getByRole('button', {
      name: 'Actions',
      exact: true,
    });
    await expect(trigger).toBeVisible();
    await expect
      .poll(async () => {
        const title = (await page
          .getByRole('heading', { level: 1 })
          .boundingBox())!;
        const button = (await trigger.boundingBox())!;
        return (
          title.x + title.width <= button.x && button.x + button.width <= width
        );
      })
      .toBe(true);
    await trigger.click();
    await expect(
      page.getByRole('menuitem', { name: 'New draft', exact: true }),
    ).toBeVisible();
    await page.getByRole('menu').press('Escape');
  }
  await page.setViewportSize({ width: 1280, height: 800 });
  await indexPage.select('Action post 01');
  await expect(page.getByText('1 selected', { exact: true })).toBeVisible();
  await page.getByRole('button', { name: 'Unselect all', exact: true }).click();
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

test('action overflow preserves whole commands with mixed, labelled and icon-only buttons', async ({
  page,
  indexPage,
}) => {
  await expect
    .poll(() =>
      indexPage.headerActions.evaluate((element) => {
        const commands = Array.from(
          element.querySelectorAll('a, button'),
        ).filter((button) => !button.closest('[inert]'));
        const centers = commands.map((button) => {
          const box = button.getBoundingClientRect();
          return box.top + box.height / 2;
        });
        return (
          centers.length === 3 &&
          Math.max(...centers) - Math.min(...centers) < 1
        );
      }),
    )
    .toBe(true);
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
    await page.getByRole('button', { name: /^Sort by Title/ }).click();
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
    if (mode === 'icon') await expect(more).toHaveCount(0);
    else await expect(more).toBeVisible();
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
    if (mode === 'icon') expect(hidden).toEqual([]);
    else {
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
