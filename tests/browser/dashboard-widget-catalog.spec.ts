import { test, expect } from './fixtures';
import { DashboardPage } from './pages/DashboardPage';
test.use({ seeder: 'DashboardWidgetsSeeder' });

test('group identities, local periods and read-only table reuse real scoped records', async ({
  page,
}) => {
  const dashboard = new DashboardPage(page);
  const reads: string[] = [];
  page.on('request', (request) => {
    if (request.url().includes('/dashboard/widgets/'))
      reads.push(new URL(request.url()).pathname);
  });
  await dashboard.goto();
  await expect(dashboard.legend('Posts by status')).toHaveText([
    'Draft9 · 50%',
    'Published9 · 50%',
  ]);
  await expect(dashboard.legend('Status distribution')).toHaveText([
    'Draft9 · 50%',
    'Published9 · 50%',
  ]);
  await expect(dashboard.table('Top posts').locator('tbody tr')).toHaveCount(5);
  await expect(
    dashboard.table('Top posts').locator('tbody tr td:first-child'),
  ).toHaveText([
    'Dashboard post 11',
    'Dashboard post 12',
    'Dashboard post 13',
    'Dashboard post 14',
    'Dashboard post 15',
  ]);
  await expect(
    dashboard.table('Top posts').locator('tbody tr td:nth-child(2)'),
  ).toHaveText(['Draft', 'Published', 'Draft', 'Published', 'Draft']);
  await expect(dashboard.table('Top posts').getByRole('checkbox')).toHaveCount(
    0,
  );
  await expect(dashboard.table('Top posts').getByRole('button')).toHaveCount(0);
  expect(reads).toEqual([]);
  await dashboard.choosePeriod('Posts by status', 'Last 14 days', true);
  await expect(dashboard.legend('Posts by status')).toHaveText([
    'Draft5 · 50%',
    'Published5 · 50%',
  ]);
  await expect(dashboard.legend('Status distribution')).toHaveText([
    'Draft9 · 50%',
    'Published9 · 50%',
  ]);
  await dashboard.choosePeriod('Daily posts', 'Last 14 days');
  await expect(dashboard.period('Daily posts')).toHaveAccessibleName(
    'Daily posts: Last 14 days',
  );
  await expect(dashboard.period('My posts')).toHaveAccessibleName(
    'My posts: Last 30 days',
  );
  await expect(dashboard.period('Quantity goal')).toHaveAccessibleName(
    'Quantity goal: Last 30 days',
  );
  await dashboard.choosePeriod('Top posts', 'Last 90 days');
  await expect(
    dashboard.table('Top posts').locator('tbody tr td:first-child'),
  ).toHaveText([
    'Dashboard post 19',
    'Dashboard post 20',
    'Dashboard post 21',
    'Dashboard post 22',
    'Dashboard post 23',
  ]);
  await dashboard.choosePeriod('Top posts', 'Last 1 days');
  await expect(
    dashboard.widget('Top posts').getByText('No data', { exact: true }),
  ).toBeVisible();
  await expect(dashboard.widget('Top posts').getByRole('table')).toHaveCount(0);
  expect(reads).toEqual([
    '/dashboard-demo/dashboard/widgets/status-bar',
    '/dashboard-demo/dashboard/widgets/post-comparison',
    '/dashboard-demo/dashboard/widgets/top-posts',
    '/dashboard-demo/dashboard/widgets/top-posts',
  ]);
  await dashboard
    .widget('Top posts')
    .getByRole('link', { name: 'View all posts' })
    .click();
  await expect(page).toHaveURL('/dashboard-demo/posts');
  await expect(
    page.getByRole('heading', { name: 'Posts', exact: true }),
  ).toBeVisible();
});

test('charts keep server tooltip values, actual previous dates and null gaps with native keyboard access', async ({
  page,
}) => {
  const dashboard = new DashboardPage(page);
  await dashboard.goto();
  await dashboard.choosePeriod('Daily posts', 'Last 14 days');
  const tooltip = await dashboard.chartTooltip('Daily posts');
  await expect(tooltip).toBeVisible();
  await expect(tooltip).toContainText('Current');
  await expect(tooltip).toContainText('Previous');
  const entries = tooltip.getByRole('listitem');
  await expect(entries).toHaveCount(2);
  const current = await entries.nth(0).innerText();
  const previous = await entries.nth(1).innerText();
  expect(current).toMatch(/\d{4}/);
  expect(previous).toMatch(/\d{4}/);
  expect(current.replace('Current', '')).not.toBe(
    previous.replace('Previous', ''),
  );
  const barWidget = dashboard.widget('Quantity by status');
  const bar = barWidget.locator('.recharts-bar-rectangle path').first();
  await bar.hover();
  const cursor = barWidget.locator('.recharts-tooltip-cursor');
  await expect(cursor).toHaveAttribute('fill', /--color-border/);
  // BarChart paints a category rectangle; ComposedChart previously drew a pale vertical line.
  expect(
    await cursor.evaluate((element) => element.getBoundingClientRect().width),
  ).toBeGreaterThan(1);
  await expect(barWidget.getByRole('tooltip')).toBeVisible();
  const bars = await dashboard.chartTooltip('Quantity by status');
  await expect(bars).toContainText('22');
  await expect(bars).toContainText('Published');
  await expect(bars).toContainText('4');
  await dashboard
    .widget('Quantity by status')
    .getByRole('application')
    .press('ArrowLeft');
  await expect(bars).toContainText('Draft');
  await expect(bars).toContainText('8');
  await expect(bars).toContainText('vs. previous 30 days');
  const area = dashboard.widget('Daily ratings');
  // Permanent markers also keep isolated values visible across null gaps.
  await expect(area.locator('.recharts-area-dot')).not.toHaveCount(0);
  await expect(
    dashboard.widget('Daily posts').locator('.recharts-line-dot'),
  ).not.toHaveCount(0);
  await dashboard.chartTooltip('Daily ratings');
  await expect(area.getByRole('tooltip')).toContainText('No data');
  await dashboard.choosePeriod('Daily ratings', 'Last 1 days');
  await expect(area.getByText('No data', { exact: true })).toBeVisible();
  await dashboard.choosePeriod('Status distribution', 'Last 1 days');
  await expect(
    dashboard
      .widget('Status distribution')
      .getByText('No data', { exact: true }),
  ).toBeVisible();
  await expect(
    dashboard.widget('Status distribution').locator('.recharts-wrapper'),
  ).toHaveCount(0);
});

test.describe('touch viewport', () => {
  test.use({ hasTouch: true });
  test('catalog is responsive in both themes and native flexible columns fit on mobile', async ({
    page,
  }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    const dashboard = new DashboardPage(page);
    await dashboard.goto();
    await dashboard.mode('Dark');
    await dashboard.widget('Status distribution').scrollIntoViewIfNeeded();
    await expect(dashboard.legend('Status distribution')).toHaveText([
      'Draft9 · 50%',
      'Published9 · 50%',
    ]);
    await dashboard.assertNoOverflow();
    await dashboard.choosePeriod('Posts by status', 'Last 14 days');
    await expect(dashboard.legend('Posts by status')).toHaveText([
      'Draft5 · 50%',
      'Published5 · 50%',
    ]);
    await dashboard.widget('Top posts').scrollIntoViewIfNeeded();
    const scrollport = dashboard
      .widget('Top posts')
      .locator('.astryx-table-scroll-wrapper');
    const dimensions = await scrollport.evaluate((element) => ({
      client: element.clientWidth,
      scroll: element.scrollWidth,
    }));
    expect(dimensions.scroll).toBe(dimensions.client);
    await scrollport.evaluate((element) => {
      element.scrollLeft = element.scrollWidth;
    });
    expect(await scrollport.evaluate((element) => element.scrollLeft)).toBe(0);
    await expect(
      dashboard
        .table('Top posts')
        .getByRole('columnheader', { name: 'Quantity', exact: true }),
    ).toBeVisible();
    await dashboard.assertNoOverflow();
    await dashboard.mode('Light');
    await dashboard.widget('Daily posts').scrollIntoViewIfNeeded();
    await dashboard.assertNoOverflow();
    const chart = dashboard.widget('Daily posts').getByRole('application');
    await expect(chart).toBeVisible();
    // Move the emulated mouse away before switching to touch input.
    await page.mouse.move(0, 0);
    await chart.locator('.recharts-line-dot').nth(1).tap();
    await expect(
      dashboard.widget('Daily posts').getByRole('tooltip'),
    ).toContainText('Current');
    await expect(
      dashboard.widget('Daily posts').getByRole('tooltip'),
    ).toContainText('Previous');
  });
});
