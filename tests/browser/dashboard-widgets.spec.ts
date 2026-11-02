import { AppShell } from './pages/AppShell';
import { test, expect } from './fixtures';
import { DashboardPage } from './pages/DashboardPage';
test.use({ seeder: 'DashboardWidgetsSeeder' });

test('real dashboard, independent periods, extension and shell navigation', async ({
  page,
}) => {
  const dashboard = new DashboardPage(page);
  const reads: string[] = [];
  page.on('request', (request) => {
    if (request.url().includes('/dashboard/widgets/'))
      reads.push(request.url());
  });
  await dashboard.goto();
  await expect(
    dashboard.widget('My posts').getByText('18', { exact: true }),
  ).toBeVisible();
  await expect(
    dashboard.widget('Recent posts').getByText('10', { exact: true }),
  ).toBeVisible();
  await expect(
    dashboard.widget('Published posts').getByText('15', { exact: true }),
  ).toBeVisible();
  await expect(dashboard.widget('Publishing summary')).toContainText(
    'Draft15Published15',
  );
  await expect(dashboard.widget('Goal exceeded')).toContainText('120%');
  await expect(
    dashboard.widget('Goal exceeded').getByRole('progressbar'),
  ).toHaveAttribute('aria-valuenow', '100');
  await expect(dashboard.widget('No ratings yet')).toContainText('No data');
  await expect(
    dashboard.widget('No ratings yet').getByRole('button'),
  ).toHaveCount(0);
  expect(reads).toEqual([]);
  await dashboard.choosePeriod('My posts', 'Last 14 days', true);
  await expect(
    dashboard.widget('My posts').getByText('10', { exact: true }),
  ).toBeVisible();
  await expect(dashboard.period('My posts')).toHaveAccessibleName(
    'My posts: Last 14 days',
  );
  await expect(
    dashboard.widget('Quantity goal').getByText('44', { exact: true }),
  ).toBeVisible();
  await dashboard.choosePeriod('Quantity goal', 'Last 90 days');
  await expect(
    dashboard.widget('Quantity goal').getByText('68', { exact: true }),
  ).toBeVisible();
  await expect(dashboard.widget('Quantity goal')).toContainText('227%');
  await expect(dashboard.period('My posts')).toHaveAccessibleName(
    'My posts: Last 14 days',
  );
  expect(reads.map((value) => new URL(value).pathname)).toEqual([
    '/dashboard-demo/dashboard/widgets/my-posts',
    '/dashboard-demo/dashboard/widgets/quantity-goal',
  ]);
  await dashboard.assertNoOverflow();
  await page.getByRole('link', { name: 'Posts', exact: true }).click();
  await expect(
    page.getByRole('link', { name: 'Posts', exact: true }),
  ).toHaveAttribute('aria-current', 'page');
  await new AppShell(page).account();
  await expect(
    page.getByRole('form', { name: 'Edit profile', exact: true }),
  ).toBeVisible();
  await expect(page.locator('nav [aria-current="page"]')).toHaveCount(0);
  await page.getByRole('link', { name: 'Dashboard', exact: true }).click();
  await expect(
    page.getByRole('link', { name: 'Dashboard', exact: true }),
  ).toHaveAttribute('aria-current', 'page');
  await dashboard.mode('Light');
  await dashboard.mode('Dark');
});

test('failed local reads retain confirmed data and can retry; leaving cancels the pending read', async ({
  page,
}) => {
  const dashboard = new DashboardPage(page);
  await dashboard.goto();
  const url = '**/dashboard/widgets/my-posts*';
  for (const status of [500, 419]) {
    await page.route(url, (route) =>
      route.fulfill({
        status,
        contentType: 'application/json',
        body: JSON.stringify({ message: 'private detail must not leak' }),
      }),
    );
    await dashboard.choosePeriod('My posts', 'Last 14 days');
    await expect(dashboard.widget('My posts').getByRole('alert')).toHaveText(
      status === 419
        ? 'Your session has expired. Sign in again to continue.'
        : 'Unable to load this widget.',
    );
    await expect(
      dashboard.widget('My posts').getByText('18', { exact: true }),
    ).toBeVisible();
    await expect(dashboard.period('My posts')).toHaveAccessibleName(
      'My posts: Last 30 days',
    );
    await expect(dashboard.period('My posts')).toBeEnabled();
    await expect(
      dashboard.widget('Recent posts').getByRole('alert'),
    ).toHaveCount(0);
    await page.unroute(url);
  }
  await page.route(url, (route) => route.abort('failed'));
  await dashboard.choosePeriod('My posts', 'Last 14 days');
  await expect(dashboard.widget('My posts').getByRole('alert')).toHaveText(
    'Unable to load this widget.',
  );
  await page.unroute(url);
  await dashboard.choosePeriod('My posts', 'Last 14 days');
  await expect(
    dashboard.widget('My posts').getByText('10', { exact: true }),
  ).toBeVisible();
  await expect(dashboard.widget('My posts').getByRole('alert')).toHaveCount(0);
  let release!: () => void;
  const held = new Promise<void>((resolve) => {
    release = resolve;
  });
  await page.route(url, async (route) => {
    await held;
    await route.continue().catch(() => {});
  });
  await dashboard.choosePeriod('My posts', 'Last 90 days');
  await expect(dashboard.period('My posts')).toBeDisabled();
  await expect(dashboard.period('My posts')).toHaveAttribute(
    'aria-busy',
    'true',
  );
  await expect(dashboard.widget('My posts')).toHaveAttribute(
    'aria-busy',
    'true',
  );
  await page.getByRole('link', { name: 'Posts', exact: true }).click();
  await expect(page).toHaveURL('/dashboard-demo/posts');
  release();
  await page.unroute(url);
  await expect(
    page.getByRole('heading', { name: 'Posts', exact: true }),
  ).toBeVisible();
  await expect(
    page.getByRole('region', { name: 'My posts', exact: true }),
  ).toHaveCount(0);
});

test('Italian mobile dashboard preserves native layout, keyboard menu and accessible metrics', async ({
  page,
}) => {
  await page.setViewportSize({ width: 390, height: 844 });
  const dashboard = new DashboardPage(page, '/dashboard-it');
  await dashboard.goto();
  await expect(page.locator('html')).toHaveAttribute('lang', 'it');
  await expect(
    dashboard.widget('I miei post').getByText('18', { exact: true }),
  ).toBeVisible();
  await dashboard.choosePeriod('I miei post', 'Ultimi 14 giorni', true);
  await expect(
    dashboard.widget('I miei post').getByText('10', { exact: true }),
  ).toBeVisible();
  await expect(dashboard.widget('I miei post')).toContainText('+42,9%');
  await expect(
    dashboard
      .widget('I miei post')
      .getByRole('img', { name: 'Andamento negli ultimi 14 giorni' }),
  ).toBeVisible();
  await dashboard.mode('Scuro');
  await dashboard.assertNoOverflow();
  await dashboard.widget('Obiettivo superato').scrollIntoViewIfNeeded();
  await expect(dashboard.widget('Obiettivo superato')).toContainText('120%');
  await dashboard.widget('Riepilogo pubblicazioni').scrollIntoViewIfNeeded();
  await expect(dashboard.widget('Riepilogo pubblicazioni')).toContainText(
    'Bozza15Pubblicato15',
  );
  await dashboard.mode('Chiaro');
  await dashboard.assertNoOverflow();
});
