import { test, expect } from './fixtures';
import type { Page } from '@playwright/test';
import { RecordPickerDialog } from './pages/RecordPickerDialog';
import { ResourceIndexPage } from './pages/ResourceIndexPage';
import { ResourceRelationPage } from './pages/ResourceRelationPage';
import { AppShell } from './pages/AppShell';

test.use({ seeder: 'HasManyAssociationsSeeder' });

async function related(
  page: Page,
  title = 'G Associate review',
  relation = 'Notes',
) {
  await page.goto('/admin/relation-posts');
  const index = new ResourceIndexPage(page);
  await index.simpleSearch.fill(title);
  await index.simpleSearch.press('Enter');
  await index.view(title);
  await page
    .getByRole('navigation', { name: 'Record navigation', exact: true })
    .getByRole('link', { name: relation, exact: true })
    .click();
  await expect(
    page.getByRole('heading', { name: relation, exact: true }),
  ).toBeVisible();
  return new ResourceRelationPage(page);
}

test('Associate preserves choices across pages/sort/size, resets on search, and Cancel never writes', async ({
  page,
}) => {
  const table = await related(page);
  const picker = new RecordPickerDialog(page, 'Associate', 'Title');
  await picker.open();
  await expect(picker.surface).toContainText(
    'Records belonging to another parent will be reassigned',
  );
  await expect(picker.row('Association note 01')).toHaveCount(0);
  await picker.select('Association note 03');
  await picker.next();
  await picker.select('Association note 13');
  await expect(picker.summary).toHaveText('2 selected');
  await picker.sort();
  await picker.pageSize(25);
  await expect(picker.summary).toHaveText('2 selected');
  await picker.search('Association note 24');
  await expect(picker.summary).toHaveText('0 selected');
  await expect(picker.rows).toHaveCount(1);
  await picker.select('Association note 24');
  await picker.cancel();
  await expect(table.rows).toHaveCount(2);
  await picker.open();
  await expect(picker.summary).toHaveText('0 selected');
  await picker.cancel();
});

test('Associate transfers free/other-parent Notes and mandatory Comments; free-only picker and empty tab stay usable', async ({
  page,
}) => {
  const table = await related(page);
  const picker = new RecordPickerDialog(page, 'Associate', 'Title');
  await picker.open();
  await picker.select('Association note 03');
  await picker.select('Association note 04');
  await picker.submit();
  await expect(table.rows).toHaveCount(4);
  await related(page, 'H Association source');
  await expect(table.row('Association note 04')).toHaveCount(0);
  await related(page, 'I Empty associations');
  const free = new RecordPickerDialog(page, 'Associate free notes', 'Title');
  await free.open();
  await expect(free.row('Association note 03')).toHaveCount(0);
  await expect(free.row('Association note 06')).toHaveCount(0);
  await free.select('Association note 05');
  await free.submit();
  await expect(table.row('Association note 05')).toBeVisible();
  await related(page, 'G Associate review', 'Comments');
  const comments = new RecordPickerDialog(page, 'Associate', 'Comment');
  await comments.open();
  await comments.select('Association comment 03');
  await comments.submit();
  await expect(table.rows).toHaveCount(3);
  await related(page, 'H Association source', 'Comments');
  await expect(table.row('Association comment 03')).toHaveCount(0);
});

test('A no-longer-admissible selection keeps the draft and cannot partially associate', async ({
  page,
}) => {
  const table = await related(page);
  const picker = new RecordPickerDialog(page, 'Associate', 'Title');
  await picker.open();
  await picker.select('Association note 03');
  await page.route('**/_actions/associate', async (route) => {
    const body = route.request().postDataJSON();
    body.data.recordKeys.push('missing');
    await route.continue({ postData: JSON.stringify(body) });
  });
  await picker.confirm.click();
  await expect(
    picker.surface.getByText('The selection is invalid.', { exact: true }),
  ).toBeVisible();
  await expect(picker.summary).toHaveText('1 selected');
  await picker.cancel();
  await page.reload();
  await expect(table.rows).toHaveCount(2);
});

test('Dissociate confirms single and all/excluded while preserving models and the other parent', async ({
  page,
}) => {
  const table = await related(page);
  await table.rowAction('Association note 02', 'Dissociate');
  const confirmation = page.getByRole('alertdialog', { name: 'Dissociate' });
  await expect(confirmation).toContainText(
    'The records will be preserved without a parent.',
  );
  await confirmation
    .getByRole('button', { name: 'Dissociate', exact: true })
    .click();
  await expect(table.rows).toHaveCount(1);
  const picker = new RecordPickerDialog(page, 'Associate', 'Title');
  await picker.open();
  await picker.select('Association note 02');
  await picker.select('Association note 03');
  await picker.submit();
  await table.select('Association note 01');
  await table.selectAllResults();
  await table.select('Association note 01', false);
  await table.bulkAction('Dissociate');
  await confirmation
    .getByRole('button', { name: 'Dissociate', exact: true })
    .click();
  await expect(table.rows).toHaveCount(1);
  await expect(table.row('Association note 01')).toBeVisible();
  await picker.open();
  await expect(picker.row('Association note 02')).toBeVisible();
  await expect(picker.row('Association note 03')).toBeVisible();
  await picker.cancel();
  await related(page, 'H Association source');
  await expect(table.rows).toHaveCount(10);
  await expect(table.row('Association note 04')).toBeVisible();
});

test('Compact Light/Dark picker keeps description, keyboard, scroll, pagination and footer usable', async ({
  page,
}) => {
  await page.setViewportSize({ width: 390, height: 844 });
  await related(page);
  const picker = new RecordPickerDialog(page, 'Associate', 'Title');
  for (const mode of ['Dark', 'Light'] as const) {
    await new AppShell(page).mode(mode);
    await picker.open();
    await expect(picker.surface).toContainText(
      'Records belonging to another parent will be reassigned',
    );
    await picker.row('Association note 03').getByRole('checkbox').focus();
    await page.keyboard.press('Space');
    await expect(picker.summary).toHaveText('1 selected');
    await picker.pageSize(25);
    await expect(picker.rows).toHaveCount(22);
    await picker.row('Association note 24').scrollIntoViewIfNeeded();
    await expect(picker.confirm).toBeInViewport();
    await expect(
      picker.surface.getByRole('button', { name: 'Rows per page' }),
    ).toBeInViewport();
    const box = await picker.surface.boundingBox();
    expect(box!.x).toBeGreaterThanOrEqual(0);
    expect(box!.x + box!.width).toBeLessThanOrEqual(391);
    await page.screenshot({
      path: `test-results/associate-${mode.toLowerCase()}.png`,
    });
    await page.keyboard.press('Escape');
    await expect(picker.surface).toHaveCount(0);
  }
});
