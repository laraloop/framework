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

test('opening a read Operation during Load more releases polling even after closing', async ({
  page,
  consumeOperations,
}) => {
  await page.clock.install();
  const index = new ResourceIndexPage(page, path);
  const drawer = new NotificationsDrawer(page);
  await index.goto();
  await index.rowAction('Operation post 01', 'Recalculate word count');
  await expect(
    page
      .getByRole('region', { name: 'Notifications', exact: true })
      .getByText('Action queued', { exact: true }),
  ).toBeVisible();
  await consumeOperations();
  await drawer.open();
  await drawer.follow('Word count recalculated');
  await drawer.expectOperation('Recalculate word count', 'Completed');

  // The first item and detail are real; only pagination timing is controlled.
  let release: (() => void) | undefined;
  await page.route('**/operations-demo/notifications?*', async (route) => {
    if (new URL(route.request().url()).searchParams.has('cursor')) {
      await new Promise<void>((resolve) => {
        release = resolve;
      });
      await route.fulfill({
        json: { items: [], nextCursor: null, unreadCount: 999 },
      });
    } else {
      const response = await route.fetch();
      await route.fulfill({
        response,
        json: { ...(await response.json()), nextCursor: 'delayed-page' },
      });
    }
  });
  await drawer.backFromOperation();
  await expect(drawer.actions).toHaveCount(1);
  await drawer.more();
  await expect.poll(() => typeof release).toBe('function');
  let counts = 0;
  let details = 0;
  page.on('request', (request) => {
    if (request.url().endsWith('/notifications/unread-count')) counts++;
    if (request.url().includes('/notifications/operations/')) details++;
  });
  try {
    await drawer.follow('Word count recalculated');
    await drawer.expectOperation('Recalculate word count', 'Completed');
    release?.();
    await page.clock.runFor(30_100);
    await expect.poll(() => counts).toBe(1);
    await expect(drawer.trigger).toHaveAccessibleName(
      'Notifications, 0 unread',
    );
    await drawer.close();
    await page.clock.runFor(30_100);
    await expect.poll(() => counts).toBe(2);
    expect(details).toBe(1);
    await expect(drawer.surface).toHaveCount(0);
  } finally {
    release?.();
    await page.unroute('**/operations-demo/notifications?*');
  }
});

test('reopening during Operation mark-read refreshes the list without stale navigation', async ({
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
  await consumeOperations();
  await drawer.open();
  await expect(drawer.actions).toHaveCount(1);
  let release: (() => void) | undefined;
  let writes = 0;
  let details = 0;
  page.on('request', (request) => {
    if (request.url().includes('/notifications/operations/')) details++;
  });
  await page.route('**/operations-demo/notifications/*', async (route) => {
    if (route.request().method() !== 'PATCH') return route.continue();
    writes++;
    const response = await route.fetch();
    expect(response.status()).toBe(204);
    await new Promise<void>((resolve) => {
      release = resolve;
    });
    await route.fulfill({ response });
  });
  await drawer.follow('Word count recalculated');
  await expect.poll(() => typeof release).toBe('function');
  await drawer.close();
  await drawer.open();
  await expect(drawer.actions).toBeDisabled();
  release?.();
  await expect(drawer.actions).toBeEnabled();
  await expect(
    drawer.list.getByRole('img', { name: 'Unread', exact: true }),
  ).toHaveCount(0);
  await expect(drawer.trigger).toHaveAccessibleName('Notifications, 0 unread');
  await expect(
    drawer.surface.getByRole('heading', { name: 'Notifications', exact: true }),
  ).toBeVisible();
  expect(writes).toBe(1);
  expect(details).toBe(0);
  const persisted = await (
    await page.request.get('/operations-demo/notifications')
  ).json();
  expect(persisted.items[0].readAt).not.toBeNull();
  await page.unroute('**/operations-demo/notifications/*');
});
