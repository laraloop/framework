import { test, expect } from './fixtures';
import { RecordPickerDialog } from './pages/RecordPickerDialog';
import { ResourceIndexPage } from './pages/ResourceIndexPage';
import { ResourceRelationPage } from './pages/ResourceRelationPage';
import { AppShell } from './pages/AppShell';
import type { Page } from '@playwright/test';
test.use({ seeder: 'BelongsToManyRelationsSeeder' });
async function related(page: Page, title = 'D Attach review') {
  await page.goto('/admin/relation-posts');
  await new ResourceIndexPage(page).view(title);
  await page
    .getByRole('navigation', { name: 'Record navigation', exact: true })
    .getByRole('link', { name: 'Tags', exact: true })
    .click();
  return new ResourceRelationPage(page);
}
test('Related is scoped to its parent, View is ordinary and empty relations expose Attach', async ({
  page,
}) => {
  const table = await related(page);
  await expect(table.rows).toHaveCount(2);
  await table.view('Catalog tag 01');
  await expect(page).toHaveURL(/\/admin\/relation-tags\/\d+$/);
  await related(page, 'E Shared tags');
  await expect(table.row('Catalog tag 03')).toBeVisible();
  await expect(table.row('Catalog tag 02')).toHaveCount(0);
  await related(page, 'F Empty tags');
  await expect(
    page.getByRole('button', { name: 'Attach', exact: true }),
  ).toBeVisible();
  const picker = new RecordPickerDialog(page);
  await picker.open();
  await expect(picker.rows).toHaveCount(10);
  await picker.cancel();
});
test('Dialog searches, excludes membership, cancels without writes and resets on reopen', async ({
  page,
}) => {
  const table = await related(page);
  const picker = new RecordPickerDialog(page);
  let release!: () => void;
  const gate = new Promise<void>((resolve) => {
    release = resolve;
  });
  await page.route('**/candidates?**', async (route) => {
    await gate;
    await route.continue();
  });
  const opening = picker.open();
  await expect(
    picker.surface.getByRole('progressbar', { name: 'Processing…' }),
  ).toBeVisible();
  await expect(
    picker.surface.getByText('No available records', { exact: true }),
  ).toHaveCount(0);
  release();
  await opening;
  await page.unroute('**/candidates?**');
  await expect(picker.row('Catalog tag 01')).toHaveCount(0);
  await picker.select('Catalog tag 03');
  await expect(picker.summary).toHaveText('1 selected');
  await picker.search('does not exist');
  await expect(
    picker.surface.getByText('No available records', { exact: true }),
  ).toBeVisible();
  await expect(picker.confirm).toBeDisabled();
  await picker.search('Catalog tag 24');
  await expect(picker.rows).toHaveCount(1);
  await picker.select('Catalog tag 24');
  await picker.cancel();
  await expect(table.rows).toHaveCount(2);
  await picker.open();
  await expect(picker.summary).toHaveText('0 selected');
  await expect(picker.rows).toHaveCount(10);
  await picker.cancel();
});
test('Explicit choices span pages, sorting and sizes; search resets them and Attach refreshes Related', async ({
  page,
}) => {
  const table = await related(page);
  const picker = new RecordPickerDialog(page);
  await table.select('Catalog tag 01');
  await picker.open();
  await picker.select('Catalog tag 03');
  await picker.next();
  await picker.select('Catalog tag 13');
  await expect(picker.summary).toHaveText('2 selected');
  await picker.sort();
  await picker.pageSize(25);
  await expect(picker.summary).toHaveText('2 selected');
  await picker.search('Catalog tag 2');
  await expect(picker.summary).toHaveText('0 selected');
  await picker.select('Catalog tag 24');
  await picker.search('');
  await picker.select('Catalog tag 03');
  await picker.select('Catalog tag 13');
  await expect(picker.summary).toHaveText('2 selected');
  await picker.submit();
  await expect(table.rows).toHaveCount(4);
  await expect(table.row('Catalog tag 13')).toBeVisible();
  await expect(table.row('Catalog tag 03')).toBeVisible();
});
test('A rejected server selection keeps the Dialog draft and writes no partial pivot', async ({
  page,
}) => {
  const table = await related(page);
  const picker = new RecordPickerDialog(page);
  await picker.open();
  await picker.select('Catalog tag 03');
  await page.route('**/_actions/attach', async (route) => {
    const body = route.request().postDataJSON();
    body.data.recordKeys.push('missing');
    await route.continue({ postData: JSON.stringify(body) });
  });
  await picker.confirm.click();
  await expect(
    picker.surface.getByText('The selection is invalid.', { exact: true }),
  ).toBeVisible();
  await expect(picker.summary).toHaveText('1 selected');
  await expect(
    picker.row('Catalog tag 03').getByRole('checkbox'),
  ).toBeChecked();
  await picker.cancel();
  await page.reload();
  await expect(table.rows).toHaveCount(2);
});
test('Detach row and all/excluded remove only the current parent links', async ({
  page,
}) => {
  const table = await related(page);
  await table.rowAction('Catalog tag 02', 'Detach');
  const dialog = page.getByRole('alertdialog');
  await expect(dialog).toContainText('The records will not be deleted.');
  await dialog.getByRole('button', { name: 'Detach', exact: true }).click();
  await expect(table.rows).toHaveCount(1);
  const picker = new RecordPickerDialog(page);
  await picker.open();
  await picker.select('Catalog tag 02');
  await picker.select('Catalog tag 03');
  await picker.submit();
  await table.select('Catalog tag 01');
  await table.selectAllResults();
  await table.select('Catalog tag 01', false);
  await table.bulkAction('Detach');
  await dialog.getByRole('button', { name: 'Detach', exact: true }).click();
  await expect(table.rows).toHaveCount(1);
  await expect(table.row('Catalog tag 01')).toBeVisible();
  await related(page, 'E Shared tags');
  await expect(table.rows).toHaveCount(2);
  await table.view('Catalog tag 03');
  await expect(page).toHaveURL(/\/relation-tags\/\d+$/);
});
test('Compact Light/Dark Dialog keeps checkbox, keyboard, scroll and footer accessible', async ({
  page,
}) => {
  await page.setViewportSize({ width: 390, height: 844 });
  await related(page);
  const picker = new RecordPickerDialog(page);
  for (const mode of ['Dark', 'Light'] as const) {
    await new AppShell(page).mode(mode);
    await picker.open();
    await picker.row('Catalog tag 03').getByRole('checkbox').focus();
    await page.keyboard.press('Space');
    await expect(picker.summary).toHaveText('1 selected');
    await picker.pageSize(25);
    await expect(picker.rows).toHaveCount(22);
    await expect(picker.confirm).toBeInViewport();
    await expect(
      picker.surface.getByRole('button', { name: 'Rows per page' }),
    ).toBeInViewport();
    const box = await picker.surface.boundingBox();
    expect(box!.x).toBeGreaterThanOrEqual(0);
    expect(box!.x + box!.width).toBeLessThanOrEqual(391);
    await page.screenshot({
      path: `test-results/attach-${mode.toLowerCase()}.png`,
    });
    await page.keyboard.press('Escape');
    await expect(picker.surface).toHaveCount(0);
  }
});
