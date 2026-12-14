import { test, expect } from './fixtures';
import { AppShell } from './pages/AppShell';
import { ActionDialog } from './pages/ActionDialog';
import { TableViewOptions } from './pages/TableViewOptions';

test.use({ seeder: 'ResponsiveShellSeeder' });

test('page size follows criteria, history and Action returns without changing targets', async ({
  page,
  indexPage,
}) => {
  await expect(indexPage.rows).toHaveCount(25);
  for (const size of [50, 100, 10]) {
    await indexPage.setPageSize(size);
    await expect(indexPage.rows).toHaveCount(size);
  }
  await indexPage.addFilter('Action post');
  await expect(indexPage.rows).toHaveCount(10);
  await indexPage.select('Action post 01');
  await indexPage.next();
  await expect(indexPage.row('Action post 11')).toBeVisible();
  await indexPage.select('Action post 11');
  await indexPage.setPageSize(25);
  expect(new URL(page.url()).searchParams.get('page')).toBeNull();
  expect(new URL(page.url()).searchParams.has('selection')).toBe(false);
  await page.goBack();
  await expect(indexPage.pageSize).toHaveText('10');
  await page.goForward();
  await expect(indexPage.pageSize).toHaveText('25');
  await expect(indexPage.rows).toHaveCount(25);
  await expect(indexPage.selectionSummary).toHaveCount(0);
  await indexPage.select('Action post 01');
  await indexPage.select('Action post 11');
  const dialog = new ActionDialog(page);
  await indexPage.action('Publish', 'Action post 01');
  await dialog.submit('Publish');
  await expect(
    dialog.surface.locator('.astryx-field-status').filter({
      hasText: 'The Published on field is required.',
    }),
  ).toBeVisible();
  expect(new URL(page.url()).searchParams.get('per_page')).toBe('25');
  expect(new URL(page.url()).searchParams.has('selection')).toBe(false);
  await expect(indexPage.selectionSummary).toHaveText('2 selected');
  await dialog.setDate('2026-10-26');
  await dialog.submit('Publish');
  await expect(dialog.surface).toHaveCount(0);
  await expect(indexPage.rows).toHaveCount(25);
  expect(new URL(page.url()).searchParams.get('per_page')).toBe('25');
  expect(new URL(page.url()).searchParams.has('selection')).toBe(false);
  await indexPage.select('Action post 01');
  await indexPage.selectAllResults();
  await indexPage.setPageSize(50);
  await expect(indexPage.rows).toHaveCount(31);
  await indexPage.bulkAction('Feature selected');
  await expect(indexPage.simpleSearch).toBeVisible();
  await expect(await indexPage.column('Featured')).toHaveText(
    Array(31).fill('Yes'),
  );
  await indexPage.addFilter('No matching records');
  await expect(page.getByText('No results', { exact: true })).toBeVisible();
  await expect(
    page.getByRole('navigation', { name: 'Pagination' }),
  ).toHaveCount(0);
  await expect(indexPage.pageSize).toHaveText('50');
});

test('native scroll owner, footer and Inertia history agree at both sides of the mobile boundary', async ({
  page,
  indexPage,
  detailPage,
}) => {
  for (const width of [1280, 767, 768, 390]) {
    await page.setViewportSize({ width, height: 800 });
    await page.goto('/admin/posts?per_page=50');
    await expect(indexPage.rows).toHaveCount(50);
    const mobile = width < 768;
    const scroller = indexPage.content;
    const inactive = indexPage.main;
    const heading = page.getByRole('heading', { level: 1 });
    const before = (await heading.boundingBox())!.y;
    await scroller.hover();
    await page.mouse.wheel(0, 500);
    await expect
      .poll(() => scroller.evaluate((el) => el.scrollTop))
      .toBeGreaterThan(100);
    expect(await inactive.evaluate((el) => el.scrollTop)).toBe(0);
    expect(await page.evaluate(() => window.scrollY)).toBe(0);
    {
      expect((await heading.boundingBox())!.y).toBe(before);
      await expect(indexPage.pageSize).toBeInViewport();
    }
    const view = indexPage
      .row('Action post 18')
      .getByRole(mobile ? 'button' : 'link', {
        name: mobile ? 'More actions' : 'View',
        exact: true,
      });
    await view.scrollIntoViewIfNeeded();
    const scroll = await scroller.evaluate((el) => el.scrollTop);
    await indexPage.view('Action post 18');
    await expect(detailPage.values.first()).toHaveText('Action post 18');
    await page.goBack();
    await expect(indexPage.rows).toHaveCount(50);
    await expect
      .poll(() => scroller.evaluate((el) => el.scrollTop))
      .toBeCloseTo(scroll, 0);
    await indexPage.pageSize.scrollIntoViewIfNeeded();
    await indexPage.pageSize.press('Enter');
    const menu = page.getByRole('menu');
    await expect(
      menu.getByRole('menuitemradio', { name: '10', exact: true }),
    ).toBeFocused();
    await expect
      .poll(async () => {
        const box = (await menu.boundingBox())!;
        const trigger = (await indexPage.pageSize.boundingBox())!;
        return box.y >= 0 && box.y + box.height <= trigger.y + 1;
      })
      .toBe(true);
    await menu.press('Escape');
    await expect(indexPage.pageSize).toBeFocused();
    if (mobile) {
      await expect(
        page.getByRole('navigation', { name: 'Pagination' }),
      ).toContainText('Page 1 of 3');
      await expect(
        page.getByRole('button', { name: 'Go to page 2', exact: true }),
      ).toHaveCount(0);
    } else
      await expect(
        page.getByRole('button', { name: 'Go to page 2', exact: true }),
      ).toBeVisible();
  }
  await indexPage.select('Action post 01');
  await page.setViewportSize({ width: 768, height: 800 });
  await expect(
    indexPage.toolbar.getByText('1 selected', { exact: true }),
  ).toBeVisible();
  await expect(
    indexPage.row('Action post 01').getByRole('checkbox'),
  ).toBeChecked();
  await expect(indexPage.pageSize).toHaveText('50');
});

test('sidebar dimensions and collapse persist across reload, Resource and mobile drawer', async ({
  page,
  indexPage,
}) => {
  const shell = new AppShell(page);
  await page.setViewportSize({ width: 1280, height: 800 });
  await expect(shell.resize).toHaveAttribute('aria-valuenow', '260');
  const handle = (await shell.resize.boundingBox())!;
  await page.mouse.move(
    handle.x + handle.width / 2,
    handle.y + handle.height / 2,
  );
  await page.mouse.down();
  await page.mouse.move(
    handle.x + handle.width / 2 + 60,
    handle.y + handle.height / 2,
    { steps: 5 },
  );
  await page.mouse.up();
  await expect
    .poll(async () => Number(await shell.resize.getAttribute('aria-valuenow')))
    .toBeGreaterThan(260);
  await shell.resize.press('ArrowRight');
  const width = await shell.resize.getAttribute('aria-valuenow');
  await shell.collapse();
  await indexPage.navigate('Extended posts');
  await expect(page).toHaveURL('/admin/extended-posts');
  await page.reload();
  await shell.expand();
  await expect(shell.resize).toHaveAttribute('aria-valuenow', width!);
  await page.setViewportSize({ width: 390, height: 844 });
  await shell.openNavigation();
  // The moving drawer can bring the panel menu under a stationary mouse.
  await page.mouse.move(0, 0);
  await indexPage.navigate('Posts');
  await expect(page).toHaveURL('/admin/posts');
  await expect(page.getByRole('dialog')).toHaveCount(0);
  await page.setViewportSize({ width: 1280, height: 800 });
  await expect(shell.resize).toHaveAttribute('aria-valuenow', width!);
  await shell.collapse();
  await page.setViewportSize({ width: 390, height: 844 });
  await shell.openNavigation();
  await page.mouse.move(0, 0);
  await indexPage.navigate('Extended posts');
  await expect(page).toHaveURL('/admin/extended-posts');
  await page.setViewportSize({ width: 1280, height: 800 });
  await expect(
    page.getByRole('button', { name: 'Expand sidebar', exact: true }),
  ).toBeVisible();
  await shell.expand();
  await expect(shell.resize).toHaveAttribute('aria-valuenow', width!);
});

test('one theme follows System live and explicit modes include overlays and unhighlighted sticky selection', async ({
  page,
  indexPage,
}) => {
  const shell = new AppShell(page);
  const heading = page.getByRole('heading', { level: 1 });
  await page.emulateMedia({ colorScheme: 'light' });
  const light = await heading.evaluate((el) => getComputedStyle(el).color);
  await page.emulateMedia({ colorScheme: 'dark' });
  await expect(heading).not.toHaveCSS('color', light);
  const dark = await heading.evaluate((el) => getComputedStyle(el).color);
  await page.emulateMedia({ colorScheme: 'light' });
  await expect(heading).toHaveCSS('color', light);
  await shell.assertMode('System');
  const view = new TableViewOptions(page);
  for (const mode of ['Dark', 'Light'] as const) {
    await shell.mode(mode);
    await page.emulateMedia({
      colorScheme: mode === 'Dark' ? 'light' : 'dark',
    });
    const color = mode === 'Dark' ? dark : light;
    await expect(heading).toHaveCSS('color', color);
    await view.open();
    await view.sticky('Start', true);
    await view.sticky('End', true);
    await view.close();
    const row = indexPage.row('Action post 01');
    await shell.colorMode.focus();
    await page.mouse.move(0, 0);
    const backgrounds = await row
      .locator('td')
      .evaluateAll((cells) =>
        cells.map((el) => getComputedStyle(el).backgroundColor),
      );
    await indexPage.select('Action post 01');
    await shell.colorMode.focus();
    await page.mouse.move(0, 0);
    await expect(row).toHaveAttribute('aria-selected', 'true');
    await expect(row.getByRole('checkbox')).toBeChecked();
    await expect
      .poll(() =>
        row
          .locator('td')
          .evaluateAll((cells) =>
            cells.map((el) => getComputedStyle(el).backgroundColor),
          ),
      )
      .toEqual(backgrounds);
    await shell.colorMode.click();
    await expect(
      shell
        .modeOption(mode)
        .getByRole('img', { name: 'Selected', exact: true }),
    ).toBeVisible();
    await expect(page.getByRole('menu')).toHaveCSS('color', color);
    await page.getByRole('menu').press('Escape');
    await indexPage.action('New draft');
    const dialog = new ActionDialog(page);
    await expect(dialog.surface.getByRole('heading')).toHaveCSS('color', color);
    await dialog.title.fill('Unsaved parameters');
    await page.emulateMedia({
      colorScheme: mode === 'Light' ? 'light' : 'dark',
    });
    await expect(dialog.title).toHaveValue('Unsaved parameters');
    await dialog.cancel();
    await shell.mode(mode);
    await indexPage.clearSelection();
    await page.reload();
    await shell.assertMode(mode);
    await expect(heading).toHaveCSS('color', color);
  }
  await shell.mode('System');
  await page.reload();
  await shell.assertMode('System');
  await indexPage.action('New draft');
  const systemDialog = new ActionDialog(page);
  await systemDialog.title.fill('Kept across OS changes');
  for (const scheme of ['dark', 'light'] as const) {
    await page.emulateMedia({ colorScheme: scheme });
    await expect(systemDialog.surface.getByRole('heading')).toHaveCSS(
      'color',
      scheme === 'dark' ? dark : light,
    );
    await expect(systemDialog.title).toHaveValue('Kept across OS changes');
  }
  await systemDialog.cancel();
});

test('real Panel boundaries reload the document, preserve preferences and tolerate unavailable storage', async ({
  page,
  indexPage,
}) => {
  const shell = new AppShell(page);
  const primaryKey = 'app:panel:admin';
  await shell.mode('Dark');
  await shell.resize.press('Shift+ArrowRight');
  const firstWidth = await shell.resize.getAttribute('aria-valuenow');
  const firstDocument = await page.evaluate(() => performance.timeOrigin);
  await indexPage.navigate('Extended posts');
  await expect(page).toHaveURL('/admin/extended-posts');
  expect(await page.evaluate(() => performance.timeOrigin)).toBe(firstDocument);
  await shell.assertMode('Dark');
  await indexPage.navigate('Posts');
  await expect(page).toHaveURL('/admin/posts');
  // Send the existing Inertia link to a second real Panel. The server response is not mocked.
  await page.route(
    '**/admin/extended-posts',
    (route) =>
      route.continue({
        url: new URL('/_browser/panel/posts', page.url()).href,
      }),
    { times: 1 },
  );
  const boundary = page.waitForResponse(
    (response) =>
      response.status() === 409 && !!response.headers()['x-inertia-location'],
  );
  await indexPage.navigate('Extended posts');
  expect((await boundary).headers()['x-inertia-location']).toContain(
    '/_browser/panel/posts',
  );
  await expect(page).toHaveURL('/_browser/panel/posts');
  expect(await page.evaluate(() => performance.timeOrigin)).not.toBe(
    firstDocument,
  );
  await shell.assertMode('System');
  await expect(shell.resize).toHaveAttribute('aria-valuenow', '260');
  await shell.mode('Light');
  const secondDocument = await page.evaluate(() => performance.timeOrigin);
  await indexPage.navigate('Extended posts');
  await expect(page).toHaveURL('/_browser/panel/extended-posts');
  expect(await page.evaluate(() => performance.timeOrigin)).toBe(
    secondDocument,
  );
  await page.goto('/admin/posts');
  await shell.assertMode('Dark');
  await expect(shell.resize).toHaveAttribute('aria-valuenow', firstWidth!);
  await page.goto('/_browser/panel/posts');
  await shell.assertMode('Light');
  await page.addInitScript((key) => {
    localStorage.setItem(key, 'invalid');
    const original = Storage.prototype.setItem;
    Storage.prototype.setItem = function (name, value) {
      if (name === key) throw new DOMException('Unavailable', 'SecurityError');
      original.call(this, name, value);
    };
  }, `laraloop:${primaryKey}:color-mode`);
  await page.goto('/admin/posts');
  await shell.assertMode('System');
  await shell.mode('Dark');
  await shell.assertMode('Dark');
  await page.reload();
  await shell.assertMode('System');
  await page.addInitScript(() => {
    Storage.prototype.getItem = () => {
      throw new DOMException('Unavailable', 'SecurityError');
    };
  });
  await page.reload();
  await shell.assertMode('System');
  await expect(indexPage.rows).toHaveCount(25);
});

test('invalid criteria recover in Index and empty views offer only contextual commands', async ({
  page,
  indexPage,
}) => {
  for (const [parameters, message] of [
    ['sort=invalid', 'Invalid sort.'],
    ['per_page=13', 'Invalid page size.'],
  ]) {
    const response = await page.goto(`/admin/posts?${parameters}`);
    expect(response?.status()).toBe(200);
    await expect(page.getByRole('table')).toHaveCount(0);
    await expect(indexPage.emptyState).toContainText(message);
    await expect(indexPage.simpleSearch).not.toHaveAttribute(
      'data-status',
      'error',
    );
    await expect(
      indexPage.emptyState.getByRole('button', {
        name: 'Reset criteria',
        exact: true,
      }),
    ).toBeVisible();
    await indexPage.resetCriteria();
    await expect(indexPage.rows).toHaveCount(25);
  }
  await page.goto('/admin/posts?filters=%7B');
  await indexPage.toggleFilters();
  await expect(indexPage.searchField).toHaveAttribute('data-status', 'error');
  await expect(indexPage.emptyState).toContainText(
    'Review the search and filters, or reset criteria to start again.',
  );
  await indexPage.resetCriteria();
  await indexPage.addFilter('Nothing matches');
  // This workaround avoids the reported focused-search condition.
  // It does NOT prove that the lost first click is fixed.
  await page.getByRole('heading', { name: 'Posts', exact: true }).click();
  await expect(indexPage.search).not.toBeFocused();
  await expect(indexPage.emptyState).toContainText('No results');
  await expect(indexPage.emptyState).toContainText(
    'No records match the current view.',
  );
  await page.setViewportSize({ width: 390, height: 844 });
  const emptyBounds = (await indexPage.emptyState.boundingBox())!;
  expect(emptyBounds.x).toBeGreaterThanOrEqual(0);
  expect(emptyBounds.x + emptyBounds.width).toBeLessThanOrEqual(390);
  const clearBounds = (await indexPage.emptyState
    .getByRole('button', { name: 'Clear filters', exact: true })
    .boundingBox())!;
  expect(clearBounds.x).toBeGreaterThan(0);
  expect(clearBounds.x + clearBounds.width).toBeLessThan(390);
  await indexPage.emptyState
    .getByRole('button', { name: 'Clear filters', exact: true })
    .click();
  await expect.poll(() => indexPage.criteria()).toEqual([]);
  await expect(indexPage.rows).toHaveCount(25);
  await page.setViewportSize({ width: 1280, height: 800 });
  await expect(
    indexPage.row('Action post 01').getByRole('checkbox'),
  ).not.toBeChecked();
  await expect(indexPage.rows).toHaveCount(25);
  await indexPage.addFilter('Nothing matches');
  const clear = indexPage.emptyState.getByRole('button', {
    name: 'Clear filters',
    exact: true,
  });
  await clear.focus();
  await clear.press('Enter');
  await expect(indexPage.rows).toHaveCount(25);
  await expect.poll(() => indexPage.criteria()).toEqual([]);
  // A confirmed invalid search during an Inertia visit clears local selection.
  await indexPage.select('Action post 01');
  await page.route('**/admin/posts?**', async (route) => {
    const url = new URL(route.request().url());
    url.searchParams.set('filters', '{');
    await route.continue({ url: url.toString() });
  });
  await page.getByRole('button', { name: 'Title' }).click();
  await expect(indexPage.emptyState).toBeVisible();
  await expect(indexPage.selectionSummary).toHaveCount(0);
  await page.unrouteAll({ behavior: 'wait' });
  await indexPage.resetCriteria();
  await expect(
    indexPage.row('Action post 01').getByRole('checkbox'),
  ).not.toBeChecked();
});
