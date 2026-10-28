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
    parentActions.getByRole('button', { name: 'Publish', exact: true }),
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
    page.getByRole('button', { name: 'Filters', exact: true }),
  ).toHaveCount(0);
  await expect(page.getByRole('checkbox')).toHaveCount(0);
  await expect(
    page.getByRole('button', { name: 'View options', exact: true }),
  ).toBeVisible();
  await detailPage.relation('Comments');
  await expect(table.search).toBeVisible();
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
  await expect(table.search).not.toHaveAttribute('aria-invalid', 'true');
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
  await expect(index.search).toBeVisible();
  await expect(index.row('Created in empty relation')).toBeVisible();
});

test('manual and global selection use contextual parameters, restore search and reset on parent changes', async ({
  page,
}) => {
  const table = new ResourceRelationPage(page);
  const dialog = new ActionDialog(page);
  await page.goto(comments);
  await table.toggleFilters();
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
  await expect(table.search).toBeVisible();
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
  await detailPage.back('Notes');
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

test('nested desktop scroll keeps both headings and footer; mobile uses AppShell and history restores scroll', async ({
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
    const scroller = mobile ? main : table.content;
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
    expect(
      await (mobile ? table.content : main).evaluate((el) => el.scrollTop),
    ).toBe(0);
    expect(await page.evaluate(() => window.scrollY)).toBe(0);
    if (mobile)
      expect((await parentHeading.boundingBox())!.y).toBeLessThan(
        before[0] - 100,
      );
    else {
      expect((await parentHeading.boundingBox())!.y).toBe(before[0]);
      expect((await heading.boundingBox())!.y).toBe(before[1]);
      await expect(table.pageSize).toBeInViewport();
    }
    const link = table
      .row('A Review comment 18')
      .getByRole('link', { name: 'View', exact: true });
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
