import { AppShell } from './pages/AppShell';
import { test, expect } from './fixtures';
import { ResourceRelationPage } from './pages/ResourceRelationPage';
import { ResourceIndexPage } from './pages/ResourceIndexPage';
import { TableViewOptions } from './pages/TableViewOptions';
import { ActionDialog } from './pages/ActionDialog';

test.use({ seeder: 'RelatedTablesSeeder' });
const parent = '/admin/related-table-posts/Related%20review%20A';
const comments = `${parent}/comments`;

test('Related criteria, view, history and empty states stay independent and Create returns canonically', async ({
  page,
  detailPage,
  formPage,
}) => {
  const table = new ResourceRelationPage(page);
  const options = new TableViewOptions(page);
  await page.goto(comments);
  const parentActions = page.getByRole('group', {
    name: 'Page actions',
    exact: true,
  });
  await expect(
    parentActions.getByRole('button', { name: 'Unpublish', exact: true }),
  ).toHaveAttribute('data-variant', 'primary');
  await expect(
    parentActions.getByRole('link', { name: 'Create', exact: true }),
  ).toHaveCount(0);
  await expect(
    page.getByRole('link', { name: 'Create', exact: true }),
  ).toBeVisible();
  await expect(table.rows).toHaveCount(10);
  await table.addFilter('Approved');
  await table.selectValue('Yes');
  await expect(table.rows).toHaveCount(10);
  await table.addFilter('Review comment');
  await expect.poll(() => table.criteria()).toHaveLength(2);
  await options.open();
  await options.visible('Created on', false);
  await options.close();
  await table.sort('Comment');
  await expect(table.rows.first()).toContainText('A Review comment 32');
  await table.next();
  await expect(table.rows).toHaveCount(6);
  await table.setPageSize(25);
  await expect(table.rows).toHaveCount(16);
  expect(new URL(page.url()).searchParams.has('page')).toBe(false);
  await page.goBack();
  await expect(table.rows).toHaveCount(6);
  await page.goForward();
  await expect(table.rows).toHaveCount(16);
  await page.reload();
  await expect(table.rows).toHaveCount(16);
  await expect.poll(() => table.criteria()).toHaveLength(2);
  await detailPage.relation('Awaiting review');
  await expect(table.rows).toHaveCount(10);
  await expect(table.search).toHaveCount(0);
  await expect(
    page.getByRole('button', { name: 'Advanced search', exact: true }),
  ).toHaveCount(0);
  await expect(page.getByRole('checkbox')).toHaveCount(0);
  await expect(
    page.getByRole('button', { name: 'View options', exact: true }),
  ).toBeVisible();
  await detailPage.relation('Comments');
  await expect(table.simpleSearch).toBeVisible();
  await expect(
    page.getByRole('columnheader', { name: /Created on/ }),
  ).toBeVisible();
  await table.addFilter('Does not exist');
  await expect(page.getByText('No results', { exact: true })).toBeVisible();
  await expect(
    page.getByRole('link', { name: 'Create', exact: true }),
  ).toBeVisible();
  await page
    .getByRole('button', { name: 'Clear filters', exact: true })
    .click();
  await expect(table.rows).toHaveCount(10);
  await page.goto(comments + '?sort=unknown');
  await expect(table.rows).toHaveCount(0);
  await expect(table.simpleSearch).not.toHaveAttribute('aria-invalid', 'true');
  await table.reset();
  await expect(table.rows).toHaveCount(10);
  await page.goto('/admin/related-table-posts/Related%20empty/comments');
  await expect(table.rows).toHaveCount(0);
  await table.create();
  await page
    .getByRole('textbox', { name: 'Comment', exact: true })
    .fill('Created in empty relation');
  await formPage.save();
  await expect(page).toHaveURL(
    '/admin/related-table-posts/Related%20empty/comments',
  );
  await expect(table.rows).toContainText(['Created in empty relation']);
  const index = new ResourceIndexPage(page, '/admin/comments');
  await index.goto();
  await expect(index.simpleSearch).toBeVisible();
  await expect(index.row('Created in empty relation')).toBeVisible();
});

test('manual and global selection use contextual parameters, restore search and reset on parent changes', async ({
  page,
}) => {
  const table = new ResourceRelationPage(page);
  const dialog = new ActionDialog(page);
  await page.goto(comments);
  await expect(table.simpleSearch).toBeVisible();
  await expect(table.search).toHaveCount(0);
  await table.select('A Review comment 01');
  await table.next();
  await expect(table.rows.first()).toContainText('A Review comment 11');
  await table.select('A Review comment 11');
  await expect(table.selectionSummary).toHaveText('2 selected');
  await table.clearSelection();
  await expect(table.search).toHaveCount(0);
  await table.toggleFilters();
  await table.addFilter('Review comment');
  await table.select('A Review comment 01');
  await table.selectAllResults();
  await table.select('A Review comment 01', false);
  await table.next();
  await expect(table.selectionSummary).toContainText('1 excluded');
  await table.bulkAction('Prefix comments');
  await dialog.submit('Prefix comments');
  await expect(
    dialog.surface.getByRole('textbox', { name: 'Prefix', exact: true }),
  ).toHaveAttribute('aria-invalid', 'true');
  await dialog.surface
    .getByRole('textbox', { name: 'Prefix', exact: true })
    .fill('Done');
  await dialog.submit('Prefix comments');
  await expect(dialog.surface).toHaveCount(0);
  await expect(table.selectionSummary).toHaveCount(0);
  await expect(table.searchField).toBeVisible();
  expect(new URL(page.url()).pathname).toBe(comments);
  expect(table.criteria()).toHaveLength(1);
  await table.setPageSize(50);
  await expect(table.rows).toHaveCount(32);
  await expect(table.row('A Review comment 01')).toBeVisible();
  await expect(table.rows.filter({ hasText: 'Done A Review' })).toHaveCount(31);
  await table.select('A Review comment 01');
  await page.goto('/admin/related-table-posts/Related%20review%20B/comments');
  await expect(table.selectionSummary).toHaveCount(0);
  await expect(table.rows.first()).toContainText('B Review comment');
  await expect(table.rows.filter({ hasText: 'Done' })).toHaveCount(0);
});

test('record parameters keep their Related group, origin and unsaved CRUD values', async ({
  page,
  detailPage,
  formPage,
}) => {
  const table = new ResourceRelationPage(page);
  const dialog = new ActionDialog(page);
  await page.goto(comments);
  await table.addFilter('A Review comment 01');
  await expect(table.rows).toHaveCount(1);
  await table.rowAction('A Review comment 01', 'Prefix comment');
  await dialog.submit('Prefix comment');
  const prefix = dialog.surface.getByRole('textbox', {
    name: 'Prefix',
    exact: true,
  });
  await expect(prefix).toHaveAttribute('aria-invalid', 'true');
  await prefix.fill('Row');
  await dialog.submit('Prefix comment');
  await expect(dialog.surface).toHaveCount(0);
  await expect(table.row('Row A Review comment 01')).toBeVisible();
  expect(new URL(page.url()).pathname).toBe(comments);
  expect(table.criteria()).toHaveLength(1);
  await table.view('Row A Review comment 01');
  const childUrl = page.url();
  await dialog.openFromHeader('Prefix comment');
  await prefix.fill('Detail');
  await dialog.submit('Prefix comment');
  await expect(dialog.surface).toHaveCount(0);
  await expect(page).toHaveURL(childUrl);
  await expect(detailPage.value('Comment')).toHaveText(
    'Detail Row A Review comment 01',
  );
  await detailPage.edit();
  const editUrl = page.url();
  const input = page.getByRole('textbox', { name: 'Comment', exact: true });
  await input.fill('Unsaved CRUD change');
  await dialog.openFromHeader('Prefix comment');
  await prefix.fill('Edit');
  await dialog.submit('Prefix comment');
  await expect(dialog.surface).toHaveCount(0);
  await expect(page).toHaveURL(editUrl);
  await expect(input).toHaveValue('Unsaved CRUD change');
  await formPage.view();
  await expect(detailPage.value('Comment')).toHaveText(
    'Edit Detail Row A Review comment 01',
  );
  await page.goto(comments);
  await detailPage.relation('Awaiting review');
  await expect(
    table.rows.first().getByRole('link', { name: 'View', exact: true }),
  ).toBeVisible();
  await expect(
    table.rows.first().getByRole('link', { name: 'Edit', exact: true }),
  ).toHaveCount(0);
  await table.view('A Review comment 03');
  await dialog.openFromHeader('Prefix comment');
  await prefix.fill('Override');
  await dialog.submit('Prefix comment');
  await expect(detailPage.value('Comment')).toHaveText(
    'Override A Review comment 03',
  );
  expect(new URL(page.url()).pathname).toContain('/unreviewedComments/');
  await page.goto(`${parent}/unreviewedComments`);
  await dialog.openFromHeader('Feature');
  await expect(page).toHaveURL(parent);
  await expect(detailPage.value('Featured')).toHaveText('Yes');
});

test('record Note presets confirm, return canonically and preserve filtered row origins', async ({
  page,
  detailPage,
}) => {
  const table = new ResourceRelationPage(page);
  const dialog = new ActionDialog(page);
  const notes = `${parent}/notes`;
  await page.goto(notes);
  await table.rowAction('A Related note 01', 'Delete');
  await dialog.cancel();
  await expect(table.row('A Related note 01')).toBeVisible();
  await table.rowAction('A Related note 01', 'Delete');
  await dialog.submit('Delete');
  await expect(dialog.surface).toHaveCount(0);
  await expect(table.row('A Related note 01')).toHaveCount(0);
  expect(new URL(page.url()).pathname).toBe(notes);
  await table.addFilter('Deletion status');
  await table.selectValue('Deleted');
  await table.view('A Related note 01');
  const childUrl = page.url();
  await expect(detailPage.editLink).toHaveCount(0);
  await dialog.openFromHeader('Restore');
  await dialog.submit('Restore');
  await expect(dialog.surface).toHaveCount(0);
  await expect(page).toHaveURL(childUrl);
  await detailPage.edit();
  await dialog.openFromHeader('Delete');
  await dialog.submit('Delete');
  await expect(page).toHaveURL(notes);
  await table.addFilter('Deletion status');
  await table.selectValue('Deleted');
  await table.sort('Title');
  await table.setPageSize(50);
  const filteredUrl = page.url();
  await table.rowAction('A Related note 02', 'Restore');
  await dialog.submit('Restore');
  await expect(dialog.surface).toHaveCount(0);
  await expect(table.row('A Related note 02')).toHaveCount(0);
  const before = new URL(filteredUrl);
  const after = new URL(page.url());
  for (const key of ['filters', 'sort', 'per_page'])
    expect(after.searchParams.get(key)).toBe(before.searchParams.get(key));
  await table.view('A Related note 01');
  await dialog.openFromHeader('Delete permanently');
  await expect(dialog.surface).toContainText('This cannot be undone.');
  await dialog.submit('Delete permanently');
  await expect(page).toHaveURL(notes);
  await table.addFilter('Deletion status');
  await table.selectValue('All');
  await table.addFilter('A Related note 01');
  await expect(table.rows).toHaveCount(0);
});

test('Related Note Detail and bulk presets preserve context and show a single rejected-action message', async ({
  page,
  detailPage,
}) => {
  const table = new ResourceRelationPage(page);
  const dialog = new ActionDialog(page);
  await page.goto(`${parent}/notes`);
  await table.addFilter('Deletion status');
  await table.selectValue('Deleted');
  await table.view('A Related note 02');
  await expect(detailPage.editLink).toHaveCount(0);
  await page.goto(`${parent}/notes`);
  await table.addFilter('Deletion status');
  await table.selectValue('All');
  await table.select('A Related note 01');
  await table.selectAllResults();
  await table.select('A Related note 01', false);
  await table.bulkAction('Restore');
  await dialog.submit('Restore');
  await expect(dialog.surface).toHaveCount(0);
  await table.editFilter('Deletion status: is');
  await table.selectValue('Deleted');
  await expect(table.rows).toHaveCount(0);
  await table.editFilter('Deletion status: is');
  await table.selectValue('Active');
  await table.select('A Related note 01');
  await table.bulkAction('Restore');
  await dialog.submit('Restore');
  await expect(
    page.getByText('No records to process.', { exact: true }),
  ).toHaveCount(1);
  await table.clearSelection();
  await table.select('A Related note 01');
  await table.selectAllResults();
  await table.select('A Related note 01', false);
  await table.bulkAction('Delete');
  await dialog.submit('Delete');
  await expect(dialog.surface).toHaveCount(0);
  await expect(table.rows).toHaveCount(1);
  await table.editFilter('Deletion status: is');
  await table.selectValue('Deleted');
  await table.select('A Related note 02');
  await table.selectAllResults();
  await table.bulkAction('Delete permanently');
  await expect(dialog.surface).toContainText('This cannot be undone.');
  await dialog.submit('Delete permanently');
  await expect(dialog.surface).toHaveCount(0);
  await expect(table.rows).toHaveCount(0);
  await page.goto('/admin/related-table-posts/Related%20review%20B/notes');
  await expect(table.rows).toHaveCount(10);
});

test('nested scroll keeps both headings and footer on desktop/mobile and history restores scroll', async ({
  page,
  detailPage,
}) => {
  const table = new ResourceRelationPage(page);
  for (const width of [1280, 390]) {
    await page.setViewportSize({ width, height: 800 });
    await page.goto(comments + '?per_page=50');
    await expect(table.rows).toHaveCount(32);
    const mobile = width < 768;
    const main = page.getByRole('main');
    const scroller = table.content;
    const parentHeading = page.getByRole('heading', { level: 1 });
    const heading = page.getByRole('heading', {
      level: 2,
      name: 'Comments',
      exact: true,
    });
    const before = [
      (await parentHeading.boundingBox())!.y,
      (await heading.boundingBox())!.y,
    ];
    await scroller.hover();
    await page.mouse.wheel(0, 500);
    await expect
      .poll(() => scroller.evaluate((el) => el.scrollTop))
      .toBeGreaterThan(100);
    expect(await main.evaluate((el) => el.scrollTop)).toBe(0);
    expect(await page.evaluate(() => window.scrollY)).toBe(0);
    expect((await parentHeading.boundingBox())!.y).toBe(before[0]);
    expect((await heading.boundingBox())!.y).toBe(before[1]);
    await expect(table.pageSize).toBeInViewport();
    const link = table
      .row('A Review comment 18')
      .getByRole(mobile ? 'button' : 'link', {
        name: mobile ? 'More actions' : 'View',
        exact: true,
      });
    await link.scrollIntoViewIfNeeded();
    const scroll = await scroller.evaluate((el) => el.scrollTop);
    await table.view('A Review comment 18');
    await expect(detailPage.value('Comment')).toHaveText('A Review comment 18');
    await page.goBack();
    await expect(table.rows).toHaveCount(32);
    await expect
      .poll(() => scroller.evaluate((el) => el.scrollTop))
      .toBeCloseTo(scroll, 0);
  }
});

test.describe('Related reader permissions', () => {
  test.use({ account: 'reader' });
  test('bulk denial remains visible once and preserves the row', async ({
    page,
  }) => {
    const table = new ResourceRelationPage(page);
    const dialog = new ActionDialog(page);
    await page.goto('/admin/related-table-posts/Read-only%20post/notes');
    await table.select('Denied related note');
    await table.bulkAction('Delete');
    await dialog.submit('Delete');
    await expect(
      page.getByText('Not allowed', { exact: true }).filter({ visible: true }),
    ).toHaveCount(1);
    await expect(table.row('Denied related note')).toBeVisible();
  });
});

test('Related sticky cells keep the native inset at origin and during scroll in both themes', async ({
  page,
}) => {
  // Two data columns fit at 980px; keep desktop navigation but narrow the actual table.
  await page.setViewportSize({ width: 780, height: 800 });
  await page.goto(comments);
  const view = new TableViewOptions(page);
  await view.open();
  await view.sticky('Start', true);
  await view.sticky('End', true);
  await view.close();
  const scroller = page.getByRole('group', { name: 'Table', exact: true });
  for (const mode of ['Light', 'Dark'] as const) {
    await page.getByRole('button', { name: 'Color mode', exact: true }).click();
    await new AppShell(page).modeOption(mode).click();
    await expect
      .poll(() =>
        page.locator('table').evaluate((table) =>
          [
            table.querySelector('thead tr')!,
            table.querySelector('tbody tr')!,
          ].every((row) => {
            const boxes = Array.from(row.children).map((cell) =>
              cell.getBoundingClientRect(),
            );
            return Math.abs(boxes[1].right - boxes[2].left) < 1;
          }),
        ),
      )
      .toBe(true);
    const first = page.locator('tbody tr').first().locator('td').nth(1);
    const left = (await first.boundingBox())!.x;
    await page.screenshot({
      path: `apps/playground/storage/app/023-related-${mode.toLowerCase()}.png`,
    });
    const background = await first.evaluate(
      (cell) => getComputedStyle(cell).backgroundColor,
    );
    expect(background).not.toBe('rgba(0, 0, 0, 0)');
    await scroller.evaluate((el) => {
      el.scrollLeft = el.scrollWidth;
    });
    await expect
      .poll(() => scroller.evaluate((el) => el.scrollLeft))
      .toBeGreaterThan(0);
    expect((await first.boundingBox())!.x).toBeCloseTo(left, 0);
    await scroller.evaluate((el) => {
      el.scrollLeft = 0;
    });
  }
});
