import { test, expect } from './fixtures';
import { AppShell } from './pages/AppShell';
import { ResourceIndexPage } from './pages/ResourceIndexPage';

test.use({ seeder: 'GlobalSearchSeeder' });

test('groups, fallback and Pages share destinations while host links load a document', async ({
  page,
  searchPalette,
  detailPage,
}) => {
  await page.goto('/search-demo/dashboard');
  const shell = new AppShell(page);
  const originalDocument = await page.evaluate(() => performance.timeOrigin);
  await expect(
    shell.sidebar
      .getByRole('group', { name: 'Content', exact: true })
      .getByRole('link'),
  ).toHaveText(['Published posts', 'Comments']);
  await expect(
    shell.sidebar
      .getByRole('group', { name: 'Resources', exact: true })
      .getByRole('link'),
  ).toHaveText(['Posts']);
  await expect(shell.sidebar.locator('.astryx-side-nav-heading')).toHaveCount(
    0,
  );
  await expect(shell.sidebar.getByText('Account', { exact: true })).toHaveCount(
    0,
  );
  await searchPalette.open();
  await expect(searchPalette.options).toHaveText([
    'Dashboard',
    'Published posts',
    'Comments',
    'Posts',
    'Account',
  ]);
  await expect(
    searchPalette.options.filter({ hasText: 'Open host' }),
  ).toHaveCount(0);
  await searchPalette.choose('Published posts');
  await expect(page).toHaveURL('/search-demo/posts');
  await expect(
    shell.sidebar.getByRole('link', { name: 'Published posts', exact: true }),
  ).toHaveAttribute('aria-current', 'page');
  await new ResourceIndexPage(page, '/search-demo/posts').view(
    'Search post 02',
  );
  await expect(detailPage.value('Title')).toHaveText('Search post 02');
  await expect(
    shell.sidebar.getByRole('link', { name: 'Published posts', exact: true }),
  ).toHaveAttribute('aria-current', 'page');
  expect(await page.evaluate(() => performance.timeOrigin)).toBe(
    originalDocument,
  );
  await shell.navigate('Posts');
  await expect(page).toHaveURL('/search-demo/all-posts');
  await expect(
    page.getByRole('cell', { name: 'Search post 01', exact: true }),
  ).toBeVisible();
  expect(await page.evaluate(() => performance.timeOrigin)).toBe(
    originalDocument,
  );
  await shell.navigate('Open host');
  await expect(page).toHaveURL('/host');
  await expect(
    page.getByRole('heading', { name: 'Playground host', exact: true }),
  ).toBeVisible();
  expect(await page.evaluate(() => performance.timeOrigin)).not.toBe(
    originalDocument,
  );
});

test('Panel menu loads a new document and preserves separate preferences and native icons', async ({
  page,
}, testInfo) => {
  const shell = new AppShell(page);
  await expect(shell.panelTrigger('Laraloop Playground')).toHaveCount(0);
  await page.goto('/search-demo/dashboard');
  await expect(
    page
      .getByRole('navigation', { name: 'Global search demo', exact: true })
      .locator('svg.lucide-layout-panel-left:visible'),
  ).toHaveCount(1);
  await shell.mode('Dark');
  await shell.resize.press('Shift+ArrowRight');
  const width = await shell.resize.getAttribute('aria-valuenow');
  await shell.collapse();
  await expect(
    shell.sidebar
      .getByRole('link', { name: 'Open host', exact: true })
      .locator('svg.lucide-external-link'),
  ).toBeVisible();
  const firstDocument = await page.evaluate(() => performance.timeOrigin);
  await shell.panelMenu('Global search demo');
  await expect(shell.panelOption('Global search demo')).toHaveAttribute(
    'aria-current',
    'true',
  );
  await expect(shell.panelOption('Global search demo')).not.toHaveAttribute(
    'href',
  );
  await expect(
    shell.panelOption('Dashboard Playground').locator('svg'),
  ).toHaveCount(0);
  await page.screenshot({
    path: testInfo.outputPath('panel-switcher-dark.png'),
  });
  await shell.panelOption('Global search demo').click();
  expect(await page.evaluate(() => performance.timeOrigin)).toBe(firstDocument);
  await expect(page).toHaveURL('/search-demo/dashboard');
  await shell.switchPanel('Global search demo', 'Dashboard Playground');
  await expect(page).toHaveURL('/dashboard-demo/dashboard');
  expect(await page.evaluate(() => performance.timeOrigin)).not.toBe(
    firstDocument,
  );
  await expect(shell.resize).toHaveAttribute('aria-valuenow', '260');
  await expect(
    page
      .getByRole('navigation', { name: 'Dashboard Playground', exact: true })
      .locator('.astryx-nav-icon'),
  ).toHaveCount(0);
  await expect(
    shell.sidebar
      .getByRole('group', { name: 'Resources', exact: true })
      .getByRole('link'),
  ).toHaveText(['Posts']);
  await shell.mode('Light');
  const secondDocument = await page.evaluate(() => performance.timeOrigin);
  await shell.switchPanel('Dashboard Playground', 'Global search demo');
  await expect(page).toHaveURL('/search-demo/dashboard');
  expect(await page.evaluate(() => performance.timeOrigin)).not.toBe(
    secondDocument,
  );
  await expect(
    page.getByRole('button', { name: 'Expand sidebar', exact: true }),
  ).toBeVisible();
  await shell.expand();
  await expect(shell.resize).toHaveAttribute('aria-valuenow', width!);
  await shell.assertMode('Dark');
  await shell.switchPanel('Global search demo', 'Dashboard Playground');
  await expect(page).toHaveURL('/dashboard-demo/dashboard');
  await shell.assertMode('Light');
});

test.describe('compact navigation', () => {
  test.use({
    viewport: { width: 390, height: 740 },
    hasTouch: true,
    isMobile: true,
  });
  test('groups and Panel menu remain accessible in Light and Dark without extra sidebar content', async ({
    page,
  }, testInfo) => {
    const shell = new AppShell(page);
    await page.goto('/search-demo/dashboard');
    for (const mode of ['Light', 'Dark'] as const) {
      await shell.mode(mode);
      await shell.openNavigation();
      await expect(
        shell.sidebar.getByRole('group', { name: 'Content', exact: true }),
      ).toBeVisible();
      await expect(
        shell.sidebar.getByRole('group', { name: 'Resources', exact: true }),
      ).toBeVisible();
      await expect(
        shell.sidebar.locator('.astryx-side-nav-heading'),
      ).toHaveCount(0);
      await expect(
        shell.sidebar.getByText('Account', { exact: true }),
      ).toHaveCount(0);
      await page.screenshot({
        path: testInfo.outputPath(`sidebar-mobile-${mode.toLowerCase()}.png`),
      });
      await shell.navigate('Comments');
      await expect(page).toHaveURL('/search-demo/comments');
      await expect(page.getByRole('dialog')).toHaveCount(0);
      await shell.panelMenu('Global search demo');
      await expect(shell.panelOption('Global search demo')).toHaveAttribute(
        'aria-current',
        'true',
      );
      await expect(shell.panelOption('Dashboard Playground')).toBeVisible();
      await page.screenshot({
        path: testInfo.outputPath(`switcher-mobile-${mode.toLowerCase()}.png`),
      });
      await shell.panelOption('Global search demo').click();
      expect(
        await page.evaluate(
          () => document.documentElement.scrollWidth <= innerWidth,
        ),
      ).toBe(true);
    }
    await shell.switchPanel('Global search demo', 'Dashboard Playground');
    await expect(page).toHaveURL('/dashboard-demo/dashboard');
    await expect(shell.panelTrigger('Dashboard Playground')).toBeVisible();
  });
});
