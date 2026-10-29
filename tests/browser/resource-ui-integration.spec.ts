import { test, expect } from './fixtures';
import { ResourceIndexPage } from './pages/ResourceIndexPage';
import { ResourcePanel } from './pages/ResourcePanel';
import { ResourceRelationPage } from './pages/ResourceRelationPage';
test.use({ seeder: 'RelatedTablesSeeder' });
const posts = '/admin/panel-posts';

test('row activation, controls, keyboard resize and close keep the list context', async ({
  page,
}) => {
  const index = new ResourceIndexPage(page, posts);
  const panel = new ResourcePanel(page);
  await index.goto();
  const origin = page.url();
  await index.select('Foundation post 01');
  await expect(panel.root).toHaveCount(0);
  await index.clearSelection();
  const row = index.row('Foundation post 01');
  await row
    .getByRole('cell', { name: 'Foundation post 01', exact: true })
    .click();
  await expect(
    panel.root.getByText('Foundation post 01', { exact: true }),
  ).toBeVisible();
  const handle = page.getByRole('separator', {
    name: 'Resize record panel',
    exact: true,
  });
  const before = await handle.getAttribute('aria-valuenow');
  await handle.press('ArrowLeft');
  await expect(handle).not.toHaveAttribute('aria-valuenow', before!);
  await panel.close();
  await row.press('Enter');
  await expect(panel.root).toBeVisible();
  await panel.close();
  await row.press('Space');
  await expect(panel.root).toBeVisible();
  await panel.close();
  await expect(row).toBeFocused();
  expect(page.url()).toBe(origin);
});

test('dirty close and replacement preserve one form across mobile and desktop', async ({
  page,
}) => {
  const index = new ResourceIndexPage(page, posts);
  const panel = new ResourcePanel(page);
  await index.goto();
  await index.action('Edit', 'Foundation post 01');
  await panel.field('Title').fill('Unsaved title');
  await panel.close();
  await expect(page.getByRole('alertdialog')).toBeVisible();
  await panel.continueEditing();
  await expect(panel.root).toBeFocused();
  await expect(panel.field('Title')).toHaveValue('Unsaved title');
  await page.setViewportSize({ width: 390, height: 844 });
  await expect(panel.field('Title')).toHaveValue('Unsaved title');
  await expect(index.rows).toHaveCount(0);
  await expect(
    page.getByRole('separator', { name: 'Resize record panel' }),
  ).toHaveCount(0);
  await panel.root
    .getByRole('tab', { name: 'Publication', exact: true })
    .click();
  await page.setViewportSize({ width: 1280, height: 900 });
  await expect(
    panel.root.getByRole('tab', { name: 'Publication', exact: true }),
  ).toHaveAttribute('aria-selected', 'true');
  // AppShell restores the table after its viewport state settles.
  await expect(index.row('Foundation post 02')).toBeVisible();
  await index.action('Edit', 'Foundation post 02');
  await panel.continueEditing();
  await panel.root.getByRole('tab', { name: 'Content', exact: true }).click();
  await expect(panel.field('Title')).toHaveValue('Unsaved title');
  await index.action('Edit', 'Foundation post 02');
  await panel.discard();
  await expect(panel.field('Title')).toHaveValue('Foundation post 02');
  await panel.close();
  await expect(panel.root).toHaveCount(0);
});

test('panel validation, processing and successful save use one write and one reread', async ({
  page,
}) => {
  const index = new ResourceIndexPage(page, posts);
  const panel = new ResourcePanel(page);
  await index.goto();
  await index.action('Edit', 'Foundation post 01');
  await panel.field('Title').fill('');
  await panel.root
    .getByRole('tab', { name: 'Publication', exact: true })
    .click();
  await panel.saveButton.click();
  await expect(panel.field('Title')).toBeFocused();
  await panel.field('Title').fill('021 Saved');
  let release!: () => void;
  const gate = new Promise<void>((resolve) => {
    release = resolve;
  });
  let writes = 0;
  let rereads = 0;
  await page.route('**/panel-posts/1', async (route) => {
    if (route.request().method() === 'PATCH') {
      writes++;
      await gate;
    }
    await route.continue();
  });
  page.on('request', (request) => {
    if (
      request.method() === 'GET' &&
      request.url().endsWith(posts) &&
      request.headers()['x-inertia']
    )
      rereads++;
  });
  await panel.saveButton.click();
  await expect(panel.cancelButton).toBeDisabled();
  await expect(panel.saveButton).toBeDisabled();
  await page.keyboard.press('Escape');
  await expect(panel.root).toBeVisible();
  release();
  await expect(panel.root).toHaveCount(0);
  await expect(index.row('021 Saved')).toBeVisible();
  expect(writes).toBe(1);
  expect(rereads).toBe(1);
});

test('obsolete preparation cannot replace a new panel and a denied load remains closable', async ({
  page,
}) => {
  const index = new ResourceIndexPage(page, posts);
  const panel = new ResourcePanel(page);
  await index.goto();
  let release!: () => void;
  let received!: () => void;
  const gate = new Promise<void>((resolve) => {
    release = resolve;
  });
  const started = new Promise<void>((resolve) => {
    received = resolve;
  });
  await page.route('**/panel-posts/1/edit', async (route) => {
    const response = await route.fetch();
    received();
    await gate;
    await route.fulfill({ response }).catch(() => {});
  });
  await index.action('Edit', 'Foundation post 01');
  await started;
  await panel.close();
  await index.action('Edit', 'Foundation post 02');
  await expect(panel.field('Title')).toHaveValue('Foundation post 02');
  release();
  await expect(panel.field('Title')).toHaveValue('Foundation post 02');
  await panel.close();
  await page.route('**/panel-posts/3', (route) =>
    route.fulfill({ status: 403, json: { message: 'Forbidden' } }),
  );
  await index.row('Foundation post 03').press('Enter');
  await expect(
    panel.root.getByText('Unable to load this detail.', { exact: true }),
  ).toBeVisible();
  await panel.close();
  await expect(panel.root).toHaveCount(0);
});

test('Related panel keeps the parent binding and collection query', async ({
  page,
  detailPage,
  formPage,
}) => {
  const index = new ResourceIndexPage(page, posts);
  const panel = new ResourcePanel(page);
  const relation = new ResourceRelationPage(page);
  await page.goto(posts + '?sort=-title');
  await index.row('Related review A').press('Enter');
  await panel.root
    .getByRole('link', { name: 'Open full page', exact: true })
    .click();
  await detailPage.relation('Comments');
  const origin = page.url();
  await relation.create();
  await panel.root.getByRole('tab', { name: 'Post', exact: true }).click();
  await expect(formPage.relationInput('Post')).toBeDisabled();
  await panel.root.getByRole('tab', { name: 'Content', exact: true }).click();
  await panel.field('Comment').fill('021 related draft');
  await panel.close();
  await panel.discard();
  expect(page.url()).toBe(origin);
  const first = relation.rows.first();
  await first.press('Enter');
  await expect(panel.field('Comment')).not.toHaveValue('021 related draft');
  await panel.close();
});

test('single and boolean quick filters share advanced criteria, search drafts and bulk return', async ({
  page,
}) => {
  const index = new ResourceIndexPage(page);
  await index.goto();
  await index.quickValue('Status is', 'Draft');
  await expect
    .poll(() => index.criteria())
    .toEqual([
      {
        field: 'status',
        operator: 'is',
        value: { type: 'enum', value: 'draft' },
      },
    ]);
  await index.quickValue('Featured is', 'No');
  await expect.poll(() => index.criteria().length).toBe(2);
  await index.simpleSearch.fill('Foundation post 03');
  expect(index.criteria()).toHaveLength(2);
  await index.simpleSearch.press('Enter');
  await expect(index.rows).toHaveCount(1);
  await index.toggleFilters();
  await expect(
    page.getByRole('button', { name: 'Status: is', exact: true }),
  ).toBeVisible();
  await index.toggleFilters();
  await index.select('Foundation post 03');
  await expect(index.simpleSearch).toHaveCount(0);
  await index.clearSelection();
  await expect(index.simpleSearch).toHaveValue('Foundation post 03');
  await index.clearFilters();
  await expect.poll(() => index.criteria()).toEqual([]);
  await page.goBack();
  await expect(index.simpleSearch).toHaveValue('Foundation post 03');
});

test('multi-value filters replace duplicate advanced conditions without changing another field', async ({
  page,
}) => {
  const index = new ResourceIndexPage(page, posts);
  const featured = {
    field: 'is_featured',
    operator: 'is',
    value: { type: 'enum', value: '0' },
  };
  const filters = [
    featured,
    {
      field: 'status',
      operator: 'is',
      value: { type: 'enum', value: 'draft' },
    },
    {
      field: 'status',
      operator: 'is_not',
      value: { type: 'enum', value: 'published' },
    },
  ];
  await page.goto(
    posts + '?' + new URLSearchParams({ filters: JSON.stringify(filters) }),
  );
  await expect(index.quickFilter('Status is one of')).toHaveText(
    'Status is one of',
  );
  await expect(
    page.getByRole('button', {
      name: 'Advanced search, 2 advanced filters',
      exact: true,
    }),
  ).toBeVisible();
  await index.quickValue('Status is one of', 'Draft');
  await page.keyboard.press('Escape');
  await expect
    .poll(() => index.criteria())
    .toEqual([
      featured,
      {
        field: 'status',
        operator: 'is_one_of',
        value: { type: 'enum_list', value: ['draft'] },
      },
    ]);
});

test('Trashed quick filter and Related boolean use their native values', async ({
  page,
  detailPage,
}) => {
  const index = new ResourceIndexPage(page, '/admin/notes');
  await index.goto();
  await index.quickValue('Deletion status is', 'All');
  await expect
    .poll(() => index.criteria())
    .toEqual([
      {
        field: 'trashed',
        operator: 'is',
        value: { type: 'enum', value: 'all' },
      },
    ]);
  await index.clearFilters();
  await expect.poll(() => index.criteria()).toEqual([]);
  await page.goto('/admin/panel-posts?sort=-title');
  await index.row('Related review A').press('Enter');
  const panel = new ResourcePanel(page);
  await panel.root
    .getByRole('link', { name: 'Open full page', exact: true })
    .click();
  await detailPage.relation('Comments');
  await index.quickValue('approved is', 'Yes');
  await expect
    .poll(() => index.criteria())
    .toEqual([
      {
        field: 'approved',
        operator: 'is',
        value: { type: 'enum', value: '1' },
      },
    ]);
});
