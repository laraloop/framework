import { test, expect } from './fixtures';
import { ResourceIndexPage } from './pages/ResourceIndexPage';
import { NotificationsDrawer } from './pages/NotificationsDrawer';
import { ActionDialog } from './pages/ActionDialog';

test.use({ seeder: 'OperationsSeeder' });
const path = '/operations-demo/posts';

test('record and global bulk stay queued until a real worker; notifications open inside the Drawer', async ({
  page,
  consumeOperations,
}) => {
  const index = new ResourceIndexPage(page, path);
  const drawer = new NotificationsDrawer(page);
  await index.goto();
  await index.rowAction('Operation post 01', 'Recalculate word count');
  await expect(
    page
      .getByRole('region', { name: 'Notifications', exact: true })
      .getByText('Action queued', { exact: true }),
  ).toBeVisible();
  await expect(
    index.row('Operation post 01').getByRole('cell').nth(2),
  ).toHaveText('—');
  await drawer.open();
  await expect(drawer.actions).toHaveCount(0);
  await drawer.close();
  const worker = await consumeOperations();
  expect(worker).toContain('Laraloop\\Operations\\RunAction');
  expect(worker).toContain('Laraloop\\Operations\\OperationNotification');
  await page.reload();
  await expect(
    index.row('Operation post 01').getByRole('cell').nth(2),
  ).toHaveText('6');
  const beforeDetail = page.url();
  await drawer.open();
  await drawer.follow('Word count recalculated');
  await drawer.expectOperation('Recalculate word count', 'Completed');
  await expect(page).toHaveURL(beforeDetail);
  await drawer.backFromOperation();
  await drawer.filter('Unread');
  await expect(drawer.actions).toHaveCount(0);
  await drawer.close();
  await index.select('Operation post 01');
  await index.selectAllResults();
  await index.select('Operation post 02', false);
  await index.bulkAction('Recalculate selected');
  await new ActionDialog(page).submit('Recalculate selected');
  await expect(
    page
      .getByRole('region', { name: 'Notifications', exact: true })
      .getByText('Action queued', { exact: true }),
  ).toBeVisible();
  await expect(
    index.row('Operation post 03').getByRole('cell').nth(2),
  ).toHaveText('—');
  await consumeOperations();
  await page.reload();
  await expect(
    index.row('Operation post 02').getByRole('cell').nth(2),
  ).toHaveText('—');
  await expect(
    index.row('Operation post 03').getByRole('cell').nth(2),
  ).toHaveText('6');
  await drawer.open();
  await drawer.follow('Selected word counts recalculated');
  await drawer.expectOperation('Recalculate selected', 'Completed');
});

test('failed operation preserves an unsaved Form; Back and Close cancel a delayed detail read', async ({
  page,
  consumeOperations,
}) => {
  const index = new ResourceIndexPage(page, path);
  const drawer = new NotificationsDrawer(page);
  await index.goto();
  await index.rowAction('Operation post 01', 'Test queued failure');
  await expect(
    page
      .getByRole('region', { name: 'Notifications', exact: true })
      .getByText('Action queued', { exact: true }),
  ).toBeVisible();
  await consumeOperations();
  await page.goto(path + '/create');
  await page.getByLabel('Title', { exact: true }).fill('Draft stays here');
  await drawer.open();
  await drawer.follow('The operation failed.');
  await drawer.expectOperation('Test queued failure', 'Failed');
  await expect(
    drawer.surface.getByText('Private fixture failure details'),
  ).toHaveCount(0);
  await drawer.backFromOperation();
  const releases: (() => void)[] = [];
  await page.route('**/notifications/operations/*', async (route) => {
    const response = await route.fetch();
    await new Promise<void>((resolve) => {
      releases.push(resolve);
    });
    await route.fulfill({ response });
  });
  await drawer.follow('The operation failed.');
  await expect.poll(() => releases.length).toBe(1);
  await drawer.backFromOperation();
  releases[0]?.();
  await expect(drawer.list).toBeVisible();
  await drawer.follow('The operation failed.');
  await expect.poll(() => releases.length).toBe(2);
  await drawer.close();
  releases[1]?.();
  await expect(page.getByLabel('Title', { exact: true })).toHaveValue(
    'Draft stays here',
  );
  await drawer.open();
  await expect(drawer.list).toBeVisible();
  await page.unroute('**/notifications/operations/*');
});
