import { test, expect } from './fixtures';
import { AppShell } from './pages/AppShell';
import { ResourceIndexPage } from './pages/ResourceIndexPage';

test.use({ seeder: 'GlobalSearchSeeder' });

test('pages and bounded records navigate to ordinary Details independently of the Table', async ({
  page,
  searchPalette,
  detailPage,
}) => {
  await page.goto('/search-demo/dashboard');
  const documents: string[] = [];
  const queries: string[] = [];
  page.on('request', (request) => {
    if (request.isNavigationRequest()) documents.push(request.url());
    if (request.url().includes('/_search')) queries.push(request.url());
  });
  await expect(
    page
      .getByRole('link', { name: 'Comments', exact: true })
      .locator('svg.lucide-table-2'),
  ).toBeVisible();
  await searchPalette.open();
  await expect(searchPalette.options).toHaveCount(5);
  await expect(
    searchPalette.options
      .filter({ hasText: 'Comments' })
      .locator('svg.lucide-table-2'),
  ).toBeVisible();
  await searchPalette.search('p');
  await expect(searchPalette.options).toHaveCount(2);
  expect(queries).toEqual([]);
  await searchPalette.choose('Published posts');
  await expect(page).toHaveURL('/search-demo/posts');
  await expect(
    page.getByRole('cell', { name: 'Search post 01', exact: true }),
  ).toHaveCount(0);
  await page.goto('/search-demo/posts?page=2&per_page=10');
  documents.length = 0;
  await searchPalette.open();
  await searchPalette.search('search');
  await expect(searchPalette.options).toHaveCount(8);
  await expect(page).toHaveURL('/search-demo/posts?page=2&per_page=10');
  await expect(
    searchPalette.options.filter({ hasText: 'Foreign' }),
  ).toHaveCount(0);
  await searchPalette.choose('Search post 01');
  await expect(page).toHaveURL(/\/search-demo\/posts\/\d+$/);
  await expect(detailPage.value('Title')).toHaveText('Search post 01');
  expect(documents).toEqual([]);
  await searchPalette.open();
  await searchPalette.search('needle');
  await expect(searchPalette.options).toHaveCount(1);
  await expect(
    searchPalette.options.locator('svg.lucide-table-2'),
  ).toBeVisible();
  await searchPalette.options.click();
  await expect(page).toHaveURL('/search-demo/comments/needle-slug-only');
  await expect(detailPage.value('Comment')).toContainText(
    'Search comment with a long title',
  );
  await searchPalette.open();
  await searchPalette.choose('Account');
  await expect(page).toHaveURL('/search-demo/account/profile');
  await searchPalette.open();
  await page.goBack();
  await expect(searchPalette.dialog).toBeHidden();
  await expect(page).toHaveURL('/search-demo/comments/needle-slug-only');
  await page.goForward();
  await expect(searchPalette.dialog).toBeHidden();
});

test('keyboard, focus and existing modals preserve native interactions and a form draft', async ({
  page,
  searchPalette,
}) => {
  await page.goto('/search-demo/posts');
  await searchPalette.trigger.focus();
  await page.keyboard.press('ControlOrMeta+k');
  await expect(searchPalette.input).toBeFocused();
  await searchPalette.search('Dashboard');
  await expect(searchPalette.options).toHaveCount(1);
  await searchPalette.input.press('ArrowDown');
  await searchPalette.input.press('Enter');
  await expect(page).toHaveURL('/search-demo/dashboard');
  await searchPalette.open();
  await searchPalette.close();
  await expect(searchPalette.trigger).toBeFocused();
  await page.goto('/search-demo/posts');
  await new ResourceIndexPage(page, '/search-demo/posts').action('New draft');
  const action = page.getByRole('dialog', { name: 'New draft', exact: true });
  await expect(action).toBeVisible();
  await action.getByRole('heading').click();
  await page.keyboard.press('ControlOrMeta+k');
  await expect(searchPalette.dialog).toBeHidden();
  await expect(action).toBeVisible();
  await action.press('Escape');
  await expect(action).toBeHidden();
  await page.goto('/search-demo/posts/create');
  const title = page.getByLabel('Title', { exact: true });
  await title.fill('Unsaved search draft');
  await title.press('ControlOrMeta+k');
  await expect(searchPalette.dialog).toBeHidden();
  await searchPalette.open();
  await searchPalette.close();
  await expect(title).toHaveValue('Unsaved search draft');
});

test('late or closed searches stay obsolete; current errors preserve local pages', async ({
  page,
  searchPalette,
}, testInfo) => {
  await page.goto('/search-demo/dashboard');
  const errors: Error[] = [];
  page.on('pageerror', (error) => errors.push(error));
  let release!: () => void;
  let started!: () => void;
  const held = new Promise<void>((resolve) => {
    release = resolve;
  });
  const pending = new Promise<void>((resolve) => {
    started = resolve;
  });
  await page.route('**/search-demo/_search?q=search', async (route) => {
    const response = await route.fetch();
    started();
    await held;
    await route.fulfill({ response });
  });
  await searchPalette.open();
  await searchPalette.search('search');
  await pending;
  // Astryx shows a decorative Spinner beside the input and announces loading natively.
  const loading = searchPalette.dialog.getByRole('progressbar', {
    includeHidden: true,
  });
  await expect(loading).toBeVisible();
  await page.screenshot({ path: testInfo.outputPath('search-loading.png') });
  await searchPalette.search('needle');
  await expect(searchPalette.options).toHaveCount(1);
  await expect(searchPalette.options).toContainText('needle-slug-only');
  release();
  await expect(searchPalette.options).toHaveCount(1);
  await page.unrouteAll({ behavior: 'wait' });
  let releaseClosed!: () => void;
  let startedClosed!: () => void;
  const heldClosed = new Promise<void>((resolve) => {
    releaseClosed = resolve;
  });
  const pendingClosed = new Promise<void>((resolve) => {
    startedClosed = resolve;
  });
  await page.route('**/search-demo/_search?q=absent', async (route) => {
    const response = await route.fetch();
    startedClosed();
    await heldClosed;
    await route.fulfill({ response });
  });
  await searchPalette.search('absent');
  await pendingClosed;
  await expect(loading).toBeVisible();
  await searchPalette.close();
  releaseClosed();
  await page.unrouteAll({ behavior: 'wait' });
  await expect(searchPalette.dialog).toBeHidden();
  await page.route('**/search-demo/_search*', (route) =>
    route.fulfill({ status: 503, contentType: 'application/json', body: '{}' }),
  );
  await searchPalette.open();
  await searchPalette.search('posts');
  await expect(
    searchPalette.dialog.getByText('Records could not be loaded.', {
      exact: true,
    }),
  ).toBeVisible();
  await expect(searchPalette.options).toHaveCount(2);
  await page.screenshot({
    path: testInfo.outputPath('search-partial-error.png'),
  });
  await page.unrouteAll();
  // An expired session with no matching local pages uses the native empty surface.
  await page.route('**/search-demo/_search*', (route) =>
    route.fulfill({ status: 401, contentType: 'application/json', body: '{}' }),
  );
  await searchPalette.search('unmatched');
  await expect(searchPalette.options).toHaveCount(0);
  await expect(
    searchPalette.dialog.locator('.astryx-command-palette-empty'),
  ).toHaveText('Records could not be loaded.');
  await expect(
    searchPalette.dialog.getByText('No results', { exact: true }),
  ).toHaveCount(0);
  await expect(
    searchPalette.dialog.locator('.astryx-command-palette-footer'),
  ).toContainText('Navigate');
  await page.screenshot({
    path: testInfo.outputPath('search-empty-error.png'),
  });
  await page.unrouteAll();
  await searchPalette.search('needle');
  await expect(searchPalette.options).toHaveCount(1);
  await expect(
    searchPalette.dialog.getByText('Records could not be loaded.', {
      exact: true,
    }),
  ).toHaveCount(0);
  await searchPalette.search('nothing-matches-this-query');
  await expect(
    searchPalette.dialog.locator('.astryx-command-palette-empty'),
  ).toHaveText('No results');
  expect(errors).toEqual([]);
});

test.describe('compact palette', () => {
  test.use({
    viewport: { width: 390, height: 740 },
    hasTouch: true,
    isMobile: true,
  });
  test('native palette remains usable in Light and Dark with long record titles', async ({
    page,
    searchPalette,
    detailPage,
  }, testInfo) => {
    await page.goto('/search-demo/dashboard');
    const shell = new AppShell(page);
    for (const mode of ['Light', 'Dark'] as const) {
      await shell.mode(mode);
      await searchPalette.trigger.tap();
      await expect(searchPalette.input).toBeFocused();
      await searchPalette.search('needle');
      await expect(searchPalette.options).toHaveCount(1);
      await expect(searchPalette.options).toContainText('long title');
      const box = await searchPalette.dialog.boundingBox();
      expect(box).not.toBeNull();
      expect(box!.x).toBeGreaterThanOrEqual(0);
      expect(box!.x + box!.width).toBeLessThanOrEqual(391);
      await page.screenshot({
        path: testInfo.outputPath(`search-${mode.toLowerCase()}.png`),
      });
      await searchPalette.close();
    }
    await searchPalette.open();
    await searchPalette.search('needle');
    await expect(searchPalette.options).toHaveCount(1);
    await searchPalette.options.tap();
    await expect(page).toHaveURL('/search-demo/comments/needle-slug-only');
    await expect(detailPage.value('Comment')).toContainText(
      'Search comment with a long title',
    );
  });
});
