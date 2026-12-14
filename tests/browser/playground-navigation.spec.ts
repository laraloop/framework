import { test, expect } from './fixtures';
import { AppShell } from './pages/AppShell';
import { ResourceIndexPage } from './pages/ResourceIndexPage';
import { NotificationsDrawer } from './pages/NotificationsDrawer';

test.use({ seeder: 'PlaygroundDemoSeeder' });

test('one dataset supports the demo tour and a return to Admin', async ({
  page,
  detailPage,
}) => {
  const shell = new AppShell(page);
  await expect(shell.sidebar.getByRole('group')).toHaveCount(5);
  await shell.navigate('Related table posts');
  await expect(page).toHaveURL('/admin/related-table-posts');
  const related = new ResourceIndexPage(page, '/admin/related-table-posts');
  await related.view(
    'Detail example with a long record key for responsive navigation and readable actions on narrow screens',
  );
  await detailPage.relation('Comments');
  await expect(
    page.getByRole('cell', { name: 'Comment 03', exact: true }),
  ).toBeVisible();
  const document = await page.evaluate(() => performance.timeOrigin);
  await shell.switchPanel('Laraloop Playground', 'Dashboard Playground');
  await expect(page).toHaveURL('/dashboard-demo/dashboard');
  expect(await page.evaluate(() => performance.timeOrigin)).not.toBe(document);
  await expect(
    page.getByRole('heading', { name: 'My posts', exact: true }),
  ).toBeVisible();
  await shell.switchPanel('Dashboard Playground', 'Global search demo');
  await expect(page).toHaveURL('/search-demo/dashboard');
  await shell.switchPanel('Global search demo', 'Notifications demo');
  await expect(page).toHaveURL('/notifications-demo/dashboard');
  const drawer = new NotificationsDrawer(page);
  await drawer.open();
  await expect(drawer.actions).toHaveCount(6);
  await drawer.follow('Playground notification 01');
  await expect(page).toHaveURL(/\/notifications-demo\/posts\/\d+$/);
  await expect(detailPage.value('Title')).toHaveText('Playground post 01');
  await shell.switchPanel('Notifications demo', 'Operations demo');
  await expect(page).toHaveURL('/operations-demo/posts');
  await expect(
    page
      .getByRole('cell', {
        name: 'Clear words for the shared Playground demo.',
        exact: true,
      })
      .first(),
  ).toBeVisible();
  await shell.switchPanel('Operations demo', 'Authentication Playground');
  await expect(page).toHaveURL('/auth/posts');
  await shell.switchPanel('Authentication Playground', 'Account demo');
  await expect(page).toHaveURL('/account-demo/account/profile');
  await expect(page.getByLabel('Name', { exact: true })).toHaveValue('Editor');
  await expect(page.getByLabel('Language', { exact: true })).toHaveCount(0);
  await shell.switchPanel('Account demo', 'Custom account demo');
  await expect(page).toHaveURL('/account-custom/account/profile');
  await page.getByRole('link', { name: 'Work', exact: true }).click();
  await expect(page).toHaveURL('/account-custom/account/work');
  await expect(page.getByLabel('Company', { exact: true })).toHaveValue(
    'Playground Studio',
  );
  await shell.switchPanel('Custom account demo', 'Laraloop Playground');
  await expect(page).toHaveURL('/admin/posts');
  await expect(
    page.getByRole('cell', { name: 'Playground post 01', exact: true }),
  ).toBeVisible();
});
