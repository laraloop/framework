import { expectFooterAtEnd } from './pages/dialogFooter';
import { test, expect } from './fixtures';
import { ResourceIndexPage } from './pages/ResourceIndexPage';
import { ResourceRelationPage } from './pages/ResourceRelationPage';

test.use({ seeder: 'RelatedTablesSeeder' });
const posts = '/admin/form-dialog-posts';
const comments = '/admin/form-dialog-comments';

test('Create and Edit retain list criteria and use one write, reload and feedback', async ({
  page,
  dialogForm,
}) => {
  const index = new ResourceIndexPage(page, posts);
  const filters = JSON.stringify([
    {
      field: 'status',
      operator: 'is',
      value: { type: 'enum', value: 'draft' },
    },
  ]);
  await page.goto(
    `${posts}?${new URLSearchParams({ filters, sort: 'title', page: '2', per_page: '10' })}`,
  );
  const origin = page.url();
  let writes = 0;
  let reloads = 0;
  page.on('request', (request) => {
    if (
      ['POST', 'PATCH'].includes(request.method()) &&
      request.url().includes(posts)
    )
      writes++;
    if (
      request.method() === 'GET' &&
      request.url() === origin &&
      request.headers()['x-inertia']
    )
      reloads++;
  });
  await index.create();
  await expect(dialogForm.root).toHaveAccessibleName('Create');
  await expect(dialogForm.closeButton).toHaveCount(1);
  await expectFooterAtEnd(dialogForm.root);
  await expect(dialogForm.sheet).toHaveCount(0);
  await dialogForm.fill('Title', '019 Dialog created');
  await dialogForm.save();
  await expect(dialogForm.root).toHaveCount(0);
  await expect(
    page
      .getByRole('region', { name: 'Notifications' })
      .getByText('Saved', { exact: true }),
  ).toHaveCount(1);
  expect(page.url()).toBe(origin);
  expect(writes).toBe(1);
  expect(reloads).toBe(1);
  const title = await index.rows.first().getByRole('cell').nth(1).innerText();
  await expect(
    index.row(title).getByRole('button', { name: 'Edit', exact: true }),
  ).toBeVisible();
  await index.action('Edit', title);
  await expect(dialogForm.root).toHaveAccessibleName('Edit');
  await expect(dialogForm.root.getByText(title, { exact: true })).toBeVisible();
  await expect(dialogForm.field('Title')).toHaveValue(title);
  await page.screenshot({
    path: test.info().outputPath('023-dialog-edit.png'),
    animations: 'disabled',
  });
  const updated = `${title} edited`;
  await dialogForm.fill('Title', updated);
  await expect(dialogForm.root.getByText(title, { exact: true })).toBeVisible();
  await dialogForm.save();
  await expect(index.row(updated)).toHaveCount(1);
  expect(page.url()).toBe(origin);
  expect(writes).toBe(2);
  expect(reloads).toBe(2);
  await page.reload();
  await expect(index.row(updated)).toHaveCount(1);
  await page.goto(posts + '?sort=title');
  await expect(index.row('019 Dialog created')).toHaveCount(1);
  await page.goto('/admin/posts/create');
  await expect(
    page.getByRole('heading', { name: 'Create · Posts', exact: true }),
  ).toBeVisible();
  await expect(dialogForm.root).toHaveCount(0);
});

test('422 reveals the inactive tab, preserves values and uses the native Typeahead', async ({
  page,
  dialogForm,
  formPage,
}) => {
  const index = new ResourceIndexPage(page, comments);
  await index.goto();
  await index.create();
  await dialogForm.fill('Comment', '019 Kept after validation');
  await dialogForm.save();
  await expect(dialogForm.banner).toHaveCount(1);
  await expect(dialogForm.banner).toContainText(
    'Please check the highlighted fields.',
  );
  await expect(dialogForm.tab('Post')).toHaveAttribute('aria-selected', 'true');
  await expect(formPage.relationInput('Post')).toBeFocused();
  await expect(formPage.relationInput('Post')).toHaveAttribute(
    'aria-invalid',
    'true',
  );
  await formPage.searchRelation('Post', 'Related review A');
  await formPage.chooseRelation('Related review A');
  await dialogForm.openTab('Content');
  await expect(dialogForm.field('Comment')).toHaveValue(
    '019 Kept after validation',
  );
  await dialogForm.save();
  await expect(dialogForm.root).toHaveCount(0);
  await expect(index.row('019 Kept after validation')).toHaveCount(1);
  await index.action('Edit', '019 Kept after validation');
  await expect(
    dialogForm.root.getByRole('button', { name: 'Prefix', exact: true }),
  ).toHaveCount(0);
  await expect(
    dialogForm.root.getByRole('link', { name: 'View', exact: true }),
  ).toHaveCount(0);
  await dialogForm.fill('Comment', 'Discard me');
  await dialogForm.cancel();
  await index.action('Edit', '019 Kept after validation');
  await expect(dialogForm.field('Comment')).toHaveValue(
    '019 Kept after validation',
  );
  await dialogForm.field('Comment').press('Escape');
  await expect(dialogForm.root).toHaveCount(0);
});

test('Related Create and Edit keep parent, tab and query while clearing selection only after success', async ({
  page,
  dialogForm,
  formPage,
  detailPage,
}) => {
  const index = new ResourceIndexPage(page, posts);
  const relation = new ResourceRelationPage(page);
  await index.goto();
  await page.goto(posts + '?sort=-title');
  await index.view('Related review A');
  await detailPage.relation('Comments');
  await relation.setPageSize(25);
  await relation.next();
  const origin = page.url();
  const firstTitle = await relation.rows
    .first()
    .getByRole('cell')
    .nth(1)
    .innerText();
  await relation.create();
  await expect(dialogForm.root).toHaveAccessibleName('Create');
  await dialogForm.openTab('Post');
  await expect(formPage.relationInput('Post')).toBeDisabled();
  await expect(
    dialogForm.root
      .locator('.astryx-token')
      .filter({ hasText: 'Related review A' }),
  ).toBeVisible();
  await expect(
    dialogForm.root.getByRole('button', {
      name: 'Related review A',
      exact: true,
    }),
  ).toHaveCount(0);
  await dialogForm.openTab('Content');
  await dialogForm.fill('Comment', 'ZZ 019 Related created');
  await dialogForm.cancel();
  await relation.create();
  await dialogForm.fill('Comment', 'ZZ 019 Related created');
  await dialogForm.save();
  await expect(dialogForm.root).toHaveCount(0);
  expect(page.url()).toBe(origin);
  await expect(relation.row('ZZ 019 Related created')).toHaveCount(1);
  await relation.select(firstTitle);
  await relation.rowAction('ZZ 019 Related created', 'Edit');
  await dialogForm.cancel();
  await expect(relation.row(firstTitle).getByRole('checkbox')).toBeChecked();
  await relation.rowAction('ZZ 019 Related created', 'Edit');
  await expect(dialogForm.root).toHaveAccessibleName('Edit');
  await dialogForm.fill('Comment', 'ZZ 019 Related edited');
  await dialogForm.save();
  await expect(relation.row('ZZ 019 Related edited')).toHaveCount(1);
  await expect(
    relation.row(firstTitle).getByRole('checkbox'),
  ).not.toBeChecked();
  expect(page.url()).toBe(origin);
  await page.reload();
  await expect(relation.row('ZZ 019 Related edited')).toHaveCount(1);
});

test('closing a pending GET cannot replace the next record or restore a discarded draft', async ({
  page,
  dialogForm,
}) => {
  const index = new ResourceIndexPage(page, posts);
  await index.goto();
  let release!: () => void;
  const gate = new Promise<void>((resolve) => {
    release = resolve;
  });
  let received!: () => void;
  const started = new Promise<void>((resolve) => {
    received = resolve;
  });
  await page.route('**/form-dialog-posts/1/edit', async (route) => {
    const response = await route.fetch();
    received();
    await gate;
    await route.fulfill({ response }).catch(() => {});
  });
  await index.action('Edit', 'Foundation post 01');
  await started;
  await dialogForm.cancel();
  await index.action('Edit', 'Foundation post 02');
  await expect(dialogForm.field('Title')).toHaveValue('Foundation post 02');
  release();
  await expect(dialogForm.field('Title')).toHaveValue('Foundation post 02');
  await dialogForm.cancel();
  await expect(dialogForm.root).toHaveCount(0);
});

test('pending submit blocks closing and repeat writes, with no resend after reload failure', async ({
  page,
  dialogForm,
}) => {
  const index = new ResourceIndexPage(page, posts);
  await index.goto();
  await index.create();
  await dialogForm.fill('Title', '019 Pending save');
  let release!: () => void;
  const gate = new Promise<void>((resolve) => {
    release = resolve;
  });
  let received!: () => void;
  const started = new Promise<void>((resolve) => {
    received = resolve;
  });
  let writes = 0;
  await page.route('**/form-dialog-posts', async (route) => {
    if (route.request().method() === 'POST') {
      writes++;
      received();
      await gate;
      await route.continue();
    } else if (route.request().headers()['x-inertia'])
      await route.abort('failed');
    else await route.continue();
  });
  await dialogForm.save();
  await started;
  await expect(dialogForm.saveButton).toBeDisabled();
  await expect(dialogForm.cancelButton).toBeDisabled();
  await dialogForm.closeButton.click();
  await expect(dialogForm.root).toBeVisible();
  await page.keyboard.press('Escape');
  await expect(dialogForm.root).toBeVisible();
  await page.keyboard.press('Enter');
  expect(writes).toBe(1);
  release();
  await expect(dialogForm.root).toHaveCount(0);
  expect(writes).toBe(1);
  await page.unroute('**/form-dialog-posts');
  await page.goto(posts + '?sort=title');
  await expect(index.row('019 Pending save')).toHaveCount(1);
});

test('failed or unexpected responses remain local and never confirm a save', async ({
  page,
  dialogForm,
}) => {
  const index = new ResourceIndexPage(page, posts);
  await index.goto();
  await page.route('**/form-dialog-posts/create', (route) =>
    route.fulfill({
      status: 200,
      contentType: 'text/html',
      body: '<h1>Login</h1>',
    }),
  );
  await index.create();
  await expect(
    dialogForm.root.getByText('Unable to load this form.', { exact: true }),
  ).toBeVisible();
  await expect(dialogForm.saveButton).toHaveCount(0);
  await dialogForm.root
    .getByRole('button', { name: 'Close', exact: true })
    .click();
  await page.unroute('**/form-dialog-posts/create');
  await index.create();
  await dialogForm.fill('Title', '019 Not confirmed');
  await page.route('**/form-dialog-posts', async (route) => {
    if (route.request().method() === 'POST')
      await route.fulfill({
        status: 500,
        contentType: 'application/json',
        body: JSON.stringify({ message: 'Private technical exception' }),
      });
    else await route.continue();
  });
  await dialogForm.save();
  await expect(
    dialogForm.root.getByText(
      'Unable to confirm the save. Check the record before submitting again.',
      { exact: true },
    ),
  ).toBeVisible();
  await expect(page.getByText('Private technical exception')).toHaveCount(0);
  await expect(dialogForm.field('Title')).toHaveValue('019 Not confirmed');
  await expect(
    page
      .getByRole('region', { name: 'Notifications' })
      .getByText('Saved', { exact: true }),
  ).toHaveCount(0);
  await dialogForm.cancel();
});

test('mobile long content scrolls natively with a reachable footer and nested popovers', async ({
  page,
  dialogForm,
  formPage,
}) => {
  await page.setViewportSize({ width: 390, height: 844 });
  const index = new ResourceIndexPage(page, posts);
  await index.goto();
  await index.create();
  await expect(dialogForm.sheet).toHaveCount(0);
  await dialogForm.openTab('Publication');
  await formPage.selectStatus('Published');
  await expect(formPage.status).toHaveText('Published');
  await expect(dialogForm.saveButton).toBeInViewport();
  await dialogForm.root.hover();
  await page.mouse.wheel(0, 700);
  await expect(dialogForm.saveButton).toBeInViewport();
  await expect(dialogForm.cancelButton).toBeInViewport();
  await dialogForm.cancel();
  await expect(dialogForm.root).toHaveCount(0);
});

test('general validation and session errors stay readable without retrying or accepting HTML success', async ({
  page,
  dialogForm,
}) => {
  const index = new ResourceIndexPage(page, posts);
  await index.goto();
  await index.create();
  await dialogForm.fill('Title', '019 Keep my input');
  let writes = 0;
  await page.route('**/form-dialog-posts', async (route) => {
    if (route.request().method() !== 'POST') return route.continue();
    writes++;
    if (writes === 1)
      return route.fulfill({
        status: 422,
        json: { errors: { record: ['This record is currently locked.'] } },
      });
    if (writes === 2)
      return route.fulfill({
        status: 200,
        contentType: 'text/html',
        body: '<h1>Login</h1>',
      });
    return route.fulfill({
      status: 419,
      json: { message: 'Technical CSRF details' },
    });
  });
  await dialogForm.save();
  await expect(
    dialogForm.root.getByText('This record is currently locked.', {
      exact: true,
    }),
  ).toBeVisible();
  await dialogForm.save();
  await expect(
    dialogForm.root.getByText(
      'Unable to confirm the save. Check the record before submitting again.',
      { exact: true },
    ),
  ).toBeVisible();
  await dialogForm.save();
  await expect(
    dialogForm.root.getByRole('link', { name: 'Sign in again', exact: true }),
  ).toHaveAttribute('href', /^\/admin\/form-dialog-posts(?:\?|$)/);
  await expect(dialogForm.field('Title')).toHaveValue('019 Keep my input');
  await expect(page.getByText('Technical CSRF details')).toHaveCount(0);
  expect(writes).toBe(3);
  await dialogForm.cancel();
});

test.describe('adaptive CRUD Form', () => {
  test.use({
    viewport: { width: 390, height: 844 },
    hasTouch: true,
    isMobile: true,
  });
  test('touch preserves one draft and its errors through resize, then reevaluates on reopening', async ({
    page,
    dialogForm,
  }) => {
    const index = new ResourceIndexPage(page, posts);
    await index.goto();
    expect(
      await page.evaluate(
        () =>
          matchMedia(
            '(width < 768px) and (pointer: coarse), (height < 500px) and (pointer: coarse)',
          ).matches,
      ),
    ).toBe(true);
    const title = await index.rows.first().getByRole('cell').nth(1).innerText();
    await index.action('Edit', title);
    await expect(dialogForm.sheet).toBeVisible();
    await expect(dialogForm.root).toHaveAccessibleName('Edit');
    await expect(dialogForm.closeButton).toHaveCount(1);
    const form = await dialogForm.root.locator('form').elementHandle();
    await dialogForm.fill('Title', '');
    await dialogForm.openTab('Publication');
    await dialogForm.save();
    await expect(dialogForm.field('Title')).toHaveAttribute(
      'aria-invalid',
      'true',
    );
    await expect(dialogForm.banner).toHaveCount(1);
    await page.screenshot({
      path: test.info().outputPath('023-touch-validation.png'),
    });
    await page.setViewportSize({ width: 768, height: 800 });
    await expect(dialogForm.sheet).toBeVisible();
    expect(await form!.evaluate((node) => node.isConnected)).toBe(true);
    await expect(dialogForm.field('Title')).toHaveValue('');
    await expect(dialogForm.field('Title')).toHaveAttribute(
      'aria-invalid',
      'true',
    );
    await expect(dialogForm.banner).toHaveCount(1);
    await dialogForm.fill('Title', '023 Touch draft saved');
    await expect(
      dialogForm.root.getByText(title, { exact: true }),
    ).toBeVisible();
    let release!: () => void;
    let received!: () => void;
    const gate = new Promise<void>((resolve) => {
      release = resolve;
    });
    const started = new Promise<void>((resolve) => {
      received = resolve;
    });
    await page.route('**/form-dialog-posts/*', async (route) => {
      if (route.request().method() === 'PATCH') {
        received();
        await gate;
      }
      await route.continue();
    });
    await dialogForm.save();
    await started;
    await expect(dialogForm.closeButton).toBeDisabled();
    await expect(dialogForm.cancelButton).toBeDisabled();
    await page.keyboard.press('Escape');
    await expect(dialogForm.sheet).toBeVisible();
    release();
    await expect(dialogForm.root).toHaveCount(0);
    await expect(
      page
        .getByRole('region', { name: 'Notifications' })
        .getByText('Saved', { exact: true }),
    ).toHaveCount(1);
    await index.create();
    await expect(dialogForm.sheet).toHaveCount(0);
    await dialogForm.closeButton.click();
    await expect(dialogForm.root).toHaveCount(0);
    await page.setViewportSize({ width: 1024, height: 499 });
    await index.create();
    await expect(dialogForm.sheet).toBeVisible();
    await dialogForm.openTab('Publication');
    await expect(dialogForm.saveButton).toBeInViewport();
    await expect(dialogForm.cancelButton).toBeInViewport();
    await dialogForm.closeButton.click();
    await expect(dialogForm.root).toHaveCount(0);
    await expect(
      page.getByRole('heading', { name: 'Dialog posts', exact: true }),
    ).toBeFocused();
  });
});
