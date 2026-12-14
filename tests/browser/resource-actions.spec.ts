import { expectFooterAtEnd } from './pages/dialogFooter';
import { test, expect, trackSubmissions } from './fixtures';
import { ActionDialog } from './pages/ActionDialog';
test.use({ seeder: 'ResourceActionsSeeder' });

test('record parameters, independent Edit state, standalone and destructive navigation', async ({
  page,
  indexPage,
  formPage,
  detailPage,
}) => {
  const dialog = new ActionDialog(page);
  await indexPage.action('Publish', 'Action post 01');
  await expect(dialog.date).toHaveValue('');
  await expectFooterAtEnd(dialog.surface);
  await expect(dialog.surface.locator('.astryx-card')).toHaveCount(0);
  await expect(
    dialog.surface.locator('.astryx-form-layout > .astryx-form-layout'),
  ).toHaveCount(1);
  await expect(
    dialog.surface.getByText('Publication date for this post.', {
      exact: true,
    }),
  ).toBeVisible();
  await dialog.submit('Publish');
  await expect(
    dialog.surface
      .locator('.astryx-field-status')
      .filter({ hasText: 'The Published on field is required.' }),
  ).toBeVisible();
  await dialog.setDate('2026-10-23');
  await dialog.submit('Publish');
  await expect(dialog.surface).toHaveCount(0);
  await expect(
    page
      .getByRole('region', { name: 'Notifications' })
      .getByText('Publication updated.', { exact: true }),
  ).toBeVisible();
  await expect(
    indexPage
      .row('Action post 01')
      .getByRole('cell', { name: 'Published', exact: true }),
  ).toBeVisible();
  await indexPage.action('Edit', 'Action post 04');
  const header = page.getByRole('group', { name: 'Page actions', exact: true });
  await expect(
    header.getByRole('button', { name: 'Publish', exact: true }),
  ).toHaveAttribute('data-variant', 'primary');
  await expect(
    header
      .locator('.astryx-overflow-list')
      .getByRole('button', { name: 'Publish', exact: true }),
  ).toHaveCount(0);
  await formPage.fillTitle('Unsaved CRUD title');
  await page
    .getByRole('group', { name: 'Page actions', exact: true })
    .getByRole('button', { name: 'Publish', exact: true })
    .click();
  await expect(dialog.date).toHaveValue('2026-10-22');
  await dialog.submit('Publish');
  await expect(dialog.surface).toHaveCount(0);
  await expect(formPage.title).toHaveValue('Unsaved CRUD title');
  await page.reload();
  await expect(formPage.title).toHaveValue('Action post 04');
  await formPage.view();
  await expect(
    header.getByRole('button', { name: 'Unpublish', exact: true }),
  ).toBeEnabled();
  await expect(
    header.getByRole('button', { name: 'Unpublish', exact: true }),
  ).toHaveAttribute('data-variant', 'primary');
  await detailPage.index();
  await indexPage.action('New draft');
  await dialog.title.fill('Action-created draft');
  await dialog.cancel();
  await expect(indexPage.row('Action-created draft')).toHaveCount(0);
  await indexPage.action('New draft');
  await expect(dialog.title).toHaveValue('');
  await dialog.title.fill('Action-created draft');
  await dialog.submit('New draft');
  await expect(
    page
      .getByRole('region', { name: 'Notifications' })
      .getByText('Draft created.', { exact: true }),
  ).toBeVisible();
  await indexPage.addFilter('Action-created draft');
  await expect(indexPage.rows).toHaveCount(1);
  await indexPage.view('Action-created draft');
  await dialog.openFromHeader('Remove');
  await expect(dialog.surface).toHaveAttribute('role', 'alertdialog');
  await expect(
    dialog.surface.getByRole('button', { name: 'Cancel', exact: true }),
  ).toBeFocused();
  await dialog.cancel();
  await expect(detailPage.values.first()).toHaveText('Action-created draft');
  await dialog.openFromHeader('Remove');
  await dialog.submit('Remove');
  await expect(page).toHaveURL('/admin/posts');
  await expect(indexPage.row('Action-created draft')).toHaveCount(0);
  await expect(
    page
      .getByRole('region', { name: 'Notifications' })
      .getByText('Post removed.', { exact: true }),
  ).toBeVisible();
  await indexPage.action('Open host');
  await expect(
    page.getByRole('heading', { name: 'Playground host' }),
  ).toBeVisible();
});

test('explicit selection persists across pages and sort; global selection excludes and authorizes before execution', async ({
  page,
  indexPage,
}) => {
  const dialog = new ActionDialog(page);
  await indexPage.addFilter('Action post');
  await expect(indexPage.rows).toHaveCount(25);
  await page
    .getByRole('checkbox', { name: 'Select all rows', exact: true })
    .check();
  await expect(
    indexPage.toolbar.getByText('25 selected', { exact: true }),
  ).toBeVisible();
  await expect(indexPage.search).toHaveCount(0);
  await indexPage.next();
  await expect(indexPage.rows).toHaveCount(6);
  await indexPage.select('Action post 30');
  await expect(
    indexPage.toolbar.getByText('26 selected', { exact: true }),
  ).toBeVisible();
  await page.getByRole('button', { name: 'Title' }).click();
  await expect(
    indexPage.toolbar.getByText('26 selected', { exact: true }),
  ).toBeVisible();
  await indexPage.selectAllResults();
  await indexPage.select('Action post 31', false);
  await expect(
    indexPage.toolbar.getByText('All selected · 1 excluded', {
      exact: true,
    }),
  ).toBeVisible();
  await indexPage.bulkAction('Publish all selected');
  await dialog.submit('Publish all selected');
  await expect(dialog.surface).toHaveCount(0);
  await expect(page.getByText('Not allowed', { exact: true })).toBeVisible();
  await expect(
    indexPage.toolbar.getByText('All selected · 1 excluded', {
      exact: true,
    }),
  ).toBeVisible();
  const submissions = trackSubmissions(page, 'POST', '/_actions/publish-many');
  await indexPage.bulkAction('Publish selected');
  await dialog.cancel();
  await expect(dialog.surface).toHaveCount(0);
  await expect(indexPage.selectionSummary).toHaveText(
    'All selected · 1 excluded',
  );
  expect(submissions).toHaveLength(0);
  await indexPage.bulkAction('Publish selected');
  await dialog.submit('Publish selected');
  await expect(dialog.surface).toHaveCount(0);
  expect(submissions).toHaveLength(1);
  const payload = submissions[0].postDataJSON();
  expect(payload.target.selection.mode).toBe('all');
  expect(payload.target.selection.excluded).toHaveLength(1);
  expect(payload.target.selection.ids).toBeUndefined();
  expect(payload.target.selection.included).toBeUndefined();
  expect(payload.origin.query.selection).toBeUndefined();
  expect(JSON.parse(payload.origin.query.filters)[0].value.value).toBe(
    'Action post',
  );
  await expect(
    page.getByText('2 records excluded by authorization.', { exact: true }),
  ).toBeVisible();
  const warning = page
    .locator('.astryx-banner-frame')
    .filter({ hasText: '2 records excluded by authorization.' });
  const warningBox = (await warning.boundingBox())!;
  const toolbarBox = (await indexPage.toolbar.boundingBox())!;
  expect(toolbarBox.y).toBeGreaterThanOrEqual(warningBox.y + warningBox.height);
  await expect(indexPage.searchField).toBeVisible();
  await expect(indexPage.selectionSummary).toHaveCount(0);
  await expect(
    indexPage
      .row('Action post 31')
      .getByRole('cell', { name: 'Draft', exact: true }),
  ).toBeVisible();
  await expect(
    indexPage
      .row('Action post 30')
      .getByRole('cell', { name: 'Published', exact: true }),
  ).toBeVisible();
  await indexPage.setPageSize(50);
  await page.reload();
  await expect(indexPage.rows).toHaveCount(31);
  // Posts 03 and 28 are denied by policy, 31 was explicitly excluded.
  for (let number = 1; number <= 31; number++) {
    const row = indexPage.row(`Action post ${String(number).padStart(2, '0')}`);
    const status = [3, 28, 31].includes(number) ? 'Draft' : 'Published';
    await expect(
      row.getByRole('cell', { name: status, exact: true }),
    ).toBeVisible();
  }
  expect(submissions).toHaveLength(1);
});

test('preparation closes safely, ignores a late response and recovers a lost session without replay', async ({
  page,
  indexPage,
}) => {
  const dialog = new ActionDialog(page);
  await page.route('**/_actions/publish/form?**', (route) =>
    route.fulfill({
      status: 200,
      contentType: 'text/html',
      body: '<html><body>Sign in</body></html>',
    }),
  );
  await indexPage.action('Publish', 'Action post 01');
  await expect(
    dialog.surface.getByText('Unable to load this action.', { exact: true }),
  ).toBeVisible();
  await expect(dialog.date).toHaveCount(0);
  await expect(
    dialog.surface.getByRole('button', { name: 'Retry', exact: true }),
  ).toBeVisible();
  await dialog.surface
    .getByRole('button', { name: 'Close', exact: true })
    .click();
  await page.unrouteAll({ behavior: 'wait' });
  // Retry belongs to preparation: recover the real form without replaying a command.
  await page.route('**/_actions/publish/form?**', (route) =>
    route.fulfill({ status: 503, contentType: 'application/json', body: '{}' }),
  );
  await indexPage.action('Publish', 'Action post 01');
  const retry = dialog.surface.getByRole('button', {
    name: 'Retry',
    exact: true,
  });
  await expect(retry).toBeVisible();
  await page.unrouteAll({ behavior: 'wait' });
  await retry.click();
  await expect(dialog.date).toHaveValue('');
  await expect(
    dialog.surface.getByText('Unable to load this action.', { exact: true }),
  ).toHaveCount(0);
  await expect(retry).toHaveCount(0);
  await dialog.cancel();
  await expect(
    indexPage
      .row('Action post 01')
      .getByRole('cell', { name: 'Draft', exact: true }),
  ).toBeVisible();
  let release!: () => void;
  const held = new Promise<void>((resolve) => {
    release = resolve;
  });
  let started!: () => void;
  const entered = new Promise<void>((resolve) => {
    started = resolve;
  });
  await page.route('**/_actions/publish/form?**', async (route) => {
    const response = await route.fetch();
    started();
    await held;
    await route.fulfill({ response }).catch(() => {});
  });
  await indexPage.action('Publish', 'Action post 01');
  await entered;
  await expect(
    dialog.surface.getByRole('progressbar', { name: 'Processing…' }),
  ).toBeVisible();
  await dialog.cancel();
  await indexPage.action('New draft');
  await expect(dialog.title).toBeVisible();
  release();
  await expect(dialog.surface.getByRole('heading')).toHaveText('New draft');
  await expect(dialog.date).toHaveCount(0);
  await dialog.cancel();
  await page.unrouteAll({ behavior: 'wait' });
  await page.context().clearCookies();
  await indexPage.action('New draft');
  await expect(
    dialog.surface.getByText(
      'Your session has expired. Sign in again to continue.',
      { exact: true },
    ),
  ).toBeVisible();
  await dialog.surface
    .getByRole('link', { name: 'Sign in again', exact: true })
    .click();
  await expect(page).toHaveURL('/login');
  await page.getByLabel('Email', { exact: true }).fill('editor@example.test');
  await page.getByLabel('Password', { exact: true }).fill('password');
  await page.getByRole('button', { name: 'Sign in', exact: true }).click();
  await expect(indexPage.rows).toHaveCount(25);
  await expect(dialog.surface).toHaveCount(0);
  await expect(
    page
      .getByRole('region', { name: 'Notifications' })
      .getByText('Draft created.', { exact: true }),
  ).toHaveCount(0);
});

test('overflow retains keyboard commands, denial descriptions and page-owned dialogs on a narrow viewport', async ({
  page,
  indexPage,
  detailPage,
}) => {
  const dialog = new ActionDialog(page);
  const row = indexPage.row('Action post 03');
  await row
    .getByRole('button', { name: 'More actions', exact: true })
    .press('Enter');
  await expect(
    page
      .getByRole('menuitem')
      .filter({ hasText: 'Unfeature this post before publishing.' }),
  ).toBeDisabled();
  await expect(
    page.getByRole('menuitem', { name: 'Unfeature', exact: true }),
  ).toBeFocused();
  await page
    .getByRole('menuitem', { name: 'Unfeature', exact: true })
    .press('Enter');
  await expect(
    row.getByRole('cell', { name: 'No', exact: true }),
  ).toBeVisible();
  await expect(
    page
      .getByRole('region', { name: 'Notifications' })
      .getByText('Post updated.', { exact: true }),
  ).toBeVisible();
  await page.setViewportSize({ width: 390, height: 844 });
  await indexPage.action('Publish', 'Action post 04');
  await expect(dialog.date).toHaveValue('2026-10-22');
  await page.setViewportSize({ width: 800, height: 844 });
  await expect(dialog.date).toHaveValue('2026-10-22');
  await page.setViewportSize({ width: 390, height: 844 });
  await page.screenshot({
    path: test.info().outputPath('resource-actions-mobile.png'),
    fullPage: true,
  });
  expect(
    await page.evaluate(
      () => document.documentElement.scrollWidth <= innerWidth,
    ),
  ).toBe(true);
  await dialog.cancel();
  await indexPage.view('Action post 04');
  const header = page.getByRole('group', { name: 'Page actions', exact: true });
  await header
    .getByRole('button', { name: 'Actions', exact: true })
    .press('Enter');
  await page
    .getByRole('menuitem', { name: 'Remove', exact: true })
    .press('Enter');
  await expect(
    dialog.surface.getByRole('button', { name: 'Cancel', exact: true }),
  ).toBeFocused();
  await dialog.surface.press('Escape');
  await expect(dialog.surface).toHaveCount(0);
  await detailPage.index();
  await indexPage.select('Action post 01');
  await indexPage.bulkAction('Publish all selected');
  await expect(dialog.surface.getByRole('heading')).toHaveText(
    'Publish all selected',
  );
  await dialog.cancel();
  await indexPage.clearSelection();
  await expect(indexPage.simpleSearch).toBeVisible();
  await expect(
    page
      .getByRole('region', { name: 'Notifications' })
      .getByText('Post updated.', { exact: true }),
  ).toHaveCount(0, { timeout: 7000 });
  await page.goBack();
  await page.goForward();
  await expect(
    page
      .getByRole('region', { name: 'Notifications' })
      .getByText('Post updated.', { exact: true }),
  ).toHaveCount(0);
});

test('bulk preparation explains when every selected record is unauthorized', async ({
  page,
  indexPage,
}) => {
  const dialog = new ActionDialog(page);
  // The demo bulk has confirmation only. Expose its preparation URL in this fixture's
  // metadata; the GET, policy decisions and 422 response still come from the real backend.
  await page.route('**/admin/posts?**', async (route) => {
    const response = await route.fetch();
    const payload = await response.json();
    const action = payload.props.actions.bulk.find(
      (item: { key: string }) => item.key === 'publish-many',
    );
    action.behavior.formUrl = `${action.behavior.submitUrl}/form`;
    await route.fulfill({ response, json: payload });
  });
  await indexPage.addFilter('Action post 03');
  await expect(indexPage.rows).toHaveCount(1);
  await indexPage.select('Action post 03');
  let submissions = 0;
  page.on('request', (request) => {
    if (
      request.method() === 'POST' &&
      request.url().includes('/_actions/publish-many')
    )
      submissions++;
  });
  const prepared = page.waitForResponse((response) =>
    response.url().includes('/_actions/publish-many/form'),
  );
  await indexPage.bulkAction('Publish selected');
  const response = await prepared;
  expect(response.status()).toBe(422);
  expect((await response.json()).errors._action).toEqual([
    'No authorized records to process.',
  ]);
  await expect(
    dialog.surface.getByText('No authorized records to process.', {
      exact: true,
    }),
  ).toBeVisible();
  await expect(dialog.surface.locator('form')).toHaveCount(0);
  await expect(
    dialog.surface.getByRole('button', {
      name: 'Publish selected',
      exact: true,
    }),
  ).toHaveCount(0);
  await expect(
    dialog.surface.getByRole('button', { name: 'Retry', exact: true }),
  ).toHaveCount(0);
  await dialog.surface
    .getByRole('button', { name: 'Close', exact: true })
    .click();
  await expect(dialog.surface).toHaveCount(0);
  await expect(
    indexPage.toolbar.getByText('1 selected', { exact: true }),
  ).toBeVisible();
  await expect(
    indexPage
      .row('Action post 03')
      .getByRole('cell', { name: 'Draft', exact: true }),
  ).toBeVisible();
  await expect(page.getByRole('region', { name: 'Notifications' })).toHaveCount(
    0,
  );
  expect(submissions).toBe(0);
});
