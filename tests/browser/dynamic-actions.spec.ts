import { test, expect } from './fixtures';
import { ActionDialog } from './pages/ActionDialog';
import { ResourceIndexPage } from './pages/ResourceIndexPage';
import { ResourceRelationPage } from './pages/ResourceRelationPage';

test.use({ seeder: 'ResourceActionsSeeder' });

test('boolean actions stay independent across rows and Unpublish confirms on Detail', async ({
  page,
  indexPage,
  detailPage,
}) => {
  const dialog = new ActionDialog(page);
  await indexPage.action('Feature', 'Action post 01');
  await expect(
    indexPage
      .row('Action post 01')
      .getByRole('cell', { name: 'Yes', exact: true }),
  ).toBeVisible();
  await indexPage.action('Unfeature', 'Action post 03');
  await expect(
    indexPage
      .row('Action post 03')
      .getByRole('cell', { name: 'No', exact: true }),
  ).toBeVisible();
  await expect(
    indexPage
      .row('Action post 01')
      .getByRole('cell', { name: 'Yes', exact: true }),
  ).toBeVisible();
  await indexPage.action('Unfeature', 'Action post 01');
  await expect(
    indexPage
      .row('Action post 01')
      .getByRole('cell', { name: 'No', exact: true }),
  ).toBeVisible();
  await indexPage.view('Action post 02');
  await dialog.openFromHeader('Unpublish');
  await expect(dialog.surface).toHaveAttribute('role', 'alertdialog');
  await expect(dialog.date).toHaveCount(0);
  await dialog.cancel();
  await expect(detailPage.value('Status')).toHaveText('Published');
  await dialog.openFromHeader('Unpublish');
  await dialog.submit('Unpublish');
  await expect(detailPage.value('Status')).toHaveText('Draft');
  await expect(detailPage.value('Published on')).toHaveText('—');
  await expect(
    page.getByRole('button', { name: 'Publish', exact: true }),
  ).toBeVisible();
});

test('a stale Form link prepares the current confirmation after another page publishes', async ({
  page,
  indexPage,
}) => {
  const dialog = new ActionDialog(page);
  const other = await page.context().newPage();
  const otherIndex = new ResourceIndexPage(other);
  const otherDialog = new ActionDialog(other);
  await otherIndex.goto();
  await otherIndex.action('Publish', 'Action post 01');
  await otherDialog.setDate('2026-10-28');
  await otherDialog.submit('Publish');
  await expect(
    otherIndex
      .row('Action post 01')
      .getByRole('cell', { name: 'Published', exact: true }),
  ).toBeVisible();
  await other.close();
  const preparation = page.waitForResponse((response) =>
    response.url().includes('/_actions/publish/form'),
  );
  await indexPage.action('Publish', 'Action post 01');
  expect((await preparation).status()).toBe(200);
  await expect(dialog.heading).toHaveText('Unpublish');
  await expect(dialog.surface).toHaveAttribute('role', 'alertdialog');
  await expect(dialog.date).toHaveCount(0);
  await dialog.cancel();
  await indexPage.action('Publish', 'Action post 01');
  await dialog.submit('Unpublish');
  await expect(dialog.surface).toHaveCount(0);
  await expect(
    indexPage
      .row('Action post 01')
      .getByRole('cell', { name: 'Draft', exact: true }),
  ).toBeVisible();
});

test('nullable preparation consumes one active response and ignores a closed or superseded interaction', async ({
  page,
  indexPage,
}) => {
  const dialog = new ActionDialog(page);
  // Transport fixture for the nullable direct branch: the actual Feature POST still uses
  // the normal server runner. Server Form/null behavior is qualified by HTTP feature tests.
  await page.route('**/admin/posts?**', async (route) => {
    const response = await route.fetch();
    const payload = await response.json();
    const action = payload.props.table.rows[0].actions.find(
      (item: { key: string }) => item.key === 'feature',
    );
    action.behavior.formUrl = `${action.behavior.submitUrl}/form`;
    action.behavior.dialog = {
      title: 'Feature',
      description: '',
      confirmLabel: 'Feature',
      cancelLabel: 'Cancel',
    };
    await route.fulfill({ response, json: payload });
  });
  await indexPage.addFilter('Action post 01');
  await expect(indexPage.rows).toHaveCount(1);
  let submissions = 0;
  page.on('request', (request) => {
    if (
      request.method() === 'POST' &&
      request.url().includes('/_actions/feature')
    )
      submissions++;
  });
  // A Form without its dialog is invalid; no command may be inferred from malformed metadata.
  await page.route('**/_actions/feature/form?**', (route) =>
    route.fulfill({
      json: {
        key: 'feature',
        form: { schema: [], values: {} },
        dialog: null,
        excludedCount: 0,
      },
    }),
  );
  await indexPage.action('Feature', 'Action post 01');
  await expect(
    dialog.surface.getByText('Unable to load this action.', { exact: true }),
  ).toBeVisible();
  await dialog.surface
    .getByRole('button', { name: 'Close', exact: true })
    .click();
  await page.unroute('**/_actions/feature/form?**');
  let release!: () => void;
  let started!: () => void;
  let delivered!: () => void;
  const held = new Promise<void>((resolve) => {
    release = resolve;
  });
  const entered = new Promise<void>((resolve) => {
    started = resolve;
  });
  const finished = new Promise<void>((resolve) => {
    delivered = resolve;
  });
  await page.route('**/_actions/feature/form?**', async (route) => {
    started();
    await held;
    await route
      .fulfill({
        json: { key: 'feature', form: null, dialog: null, excludedCount: 0 },
      })
      .catch(() => {});
    delivered();
  });
  await indexPage.action('Feature', 'Action post 01');
  await entered;
  await dialog.cancel();
  await indexPage.action('New draft');
  await expect(dialog.title).toBeVisible();
  release();
  await finished;
  await expect(dialog.heading).toHaveText('New draft');
  expect(submissions).toBe(0);
  await dialog.cancel();
  await indexPage.action('Feature', 'Action post 01');
  await expect(dialog.surface).toHaveCount(0);
  await expect(
    indexPage
      .row('Action post 01')
      .getByRole('cell', { name: 'Yes', exact: true }),
  ).toBeVisible();
  await page.unrouteAll({ behavior: 'wait' });
  await page.reload();
  await expect(
    indexPage
      .row('Action post 01')
      .getByRole('cell', { name: 'Yes', exact: true }),
  ).toBeVisible();
  expect(submissions).toBe(1);
});

test('explicit bulk operations skip only policy denials and ignore records already at the destination', async ({
  page,
  indexPage,
}) => {
  const dialog = new ActionDialog(page);
  for (const number of ['01', '02', '03'])
    await indexPage.select(`Action post ${number}`);
  await indexPage.bulkAction('Publish all selected');
  await dialog.submit('Publish all selected');
  await expect(page.getByText('Not allowed', { exact: true })).toBeVisible();
  await expect(
    indexPage
      .row('Action post 01')
      .getByRole('cell', { name: 'Draft', exact: true }),
  ).toBeVisible();
  await indexPage.bulkAction('Publish selected');
  await dialog.submit('Publish selected');
  await expect(
    page.getByText('1 records excluded by authorization.', { exact: true }),
  ).toBeVisible();
  await expect(
    indexPage
      .row('Action post 01')
      .getByRole('cell', { name: 'Published', exact: true }),
  ).toBeVisible();
  await expect(
    indexPage
      .row('Action post 03')
      .getByRole('cell', { name: 'Draft', exact: true }),
  ).toBeVisible();
  for (const number of ['01', '02', '03'])
    await indexPage.select(`Action post ${number}`);
  await indexPage.bulkAction('Unpublish selected');
  await dialog.submit('Unpublish selected');
  await expect(dialog.surface).toHaveCount(0);
  for (const number of ['01', '02', '03'])
    await expect(
      indexPage
        .row(`Action post ${number}`)
        .getByRole('cell', { name: 'Draft', exact: true }),
    ).toBeVisible();
});

test.describe('Related dynamic actions', () => {
  test.use({ seeder: 'RelatedTablesSeeder' });
  test('Approve and Unapprove preserve contextual navigation and the View-only row override', async ({
    page,
    detailPage,
    formPage,
  }) => {
    const table = new ResourceRelationPage(page);
    const dialog = new ActionDialog(page);
    const url = '/admin/related-table-posts/Related%20review%20A/comments';
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto(url);
    await table.rowAction('A Review comment 01', 'Approve');
    await table.view('A Review comment 01');
    await expect(detailPage.value('Approved')).toHaveText('Yes');
    await dialog.openFromHeader('Unapprove');
    await expect(detailPage.value('Approved')).toHaveText('No');
    await detailPage.edit();
    const updatedEdit = page.waitForResponse(
      (response) =>
        response.request().method() === 'GET' &&
        new URL(response.url()).pathname.endsWith('/edit'),
    );
    await dialog.openFromHeader('Approve');
    await updatedEdit;
    await expect(
      page
        .getByRole('group', { name: 'Page actions', exact: true })
        .getByRole('button', { name: 'Actions', exact: true }),
    ).toBeVisible();
    await formPage.view();
    await expect(detailPage.value('Approved')).toHaveText('Yes');
    await page.goto(url);
    await expect(page).toHaveURL(url);
    await detailPage.relation('Awaiting review');
    await expect(
      table.rows
        .first()
        .getByRole('button', { name: 'More actions', exact: true }),
    ).toBeVisible();
    await table.view('A Review comment 03');
    await expect(detailPage.value('Approved')).toHaveText('No');
  });
});
