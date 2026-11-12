import { discardAfterCanceledClose } from './pages/nativeSheet';
import { test, expect } from './fixtures';
import { ResourceIndexPage } from './pages/ResourceIndexPage';
import { ResourcePanel } from './pages/ResourcePanel';
import { TableViewOptions } from './pages/TableViewOptions';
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
  await expect(panel.root.locator('.astryx-banner')).toHaveCount(1);
  await expect(
    panel.root.getByText('Foundation post 01', { exact: true }),
  ).toBeVisible();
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
  await expect(
    page
      .getByRole('region', { name: 'Notifications' })
      .getByText('Saved', { exact: true }),
  ).toHaveCount(1);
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
  await index.quickValue('Status', 'Draft');
  await expect
    .poll(() => index.criteria())
    .toEqual([
      {
        field: 'status',
        operator: 'is',
        value: { type: 'enum', value: 'draft' },
      },
    ]);
  await index.quickValue('Featured', 'No');
  await expect.poll(() => index.criteria().length).toBe(2);
  await index.simpleSearch.fill('Foundation post 03');
  expect(index.criteria()).toHaveLength(2);
  await index.simpleSearch.press('Enter');
  await expect(index.rows).toHaveCount(1);
  await index.toggleFilters();
  await expect(index.filterToken('Status: is')).toBeVisible();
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
  await expect(index.quickFilter('Status')).toHaveText('Status');
  await expect(
    page.getByRole('button', {
      name: 'Advanced search, 2 advanced filters',
      exact: true,
    }),
  ).toBeVisible();
  await index.quickValue('Status', 'Draft');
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
  await index.quickValue('Status', 'Draft');
  await page.keyboard.press('Escape');
  await expect.poll(() => index.criteria()).toEqual([featured]);
});

test('Trashed quick filter and Related boolean use their native values', async ({
  page,
  detailPage,
}) => {
  const index = new ResourceIndexPage(page, '/admin/notes');
  await index.goto();
  await index.quickValue('Deletion status', 'All');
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
  await index.quickValue('Approved', 'Yes');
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

for (const kind of ['Edit', 'Create'] as const) {
  test(`discard and reopen the same ${kind} starts a clean interaction`, async ({
    page,
  }) => {
    const index = new ResourceIndexPage(page, posts);
    const panel = new ResourcePanel(page);
    await index.goto();
    const open = () =>
      index.action(kind, kind === 'Edit' ? 'Foundation post 01' : undefined);
    await open();
    const initial = kind === 'Edit' ? 'Foundation post 01' : '';
    await expect(panel.field('Title')).toHaveValue(initial);
    await panel.field('Title').fill('Draft to discard');
    await open();
    await panel.continueEditing();
    await expect(panel.field('Title')).toHaveValue('Draft to discard');
    await open();
    await panel.discard();
    await expect(panel.field('Title')).toHaveValue(initial);
    await panel.field('Title').fill('Second dirty draft');
    await panel.close();
    await expect(page.getByRole('alertdialog')).toBeVisible();
    await panel.discard();
    await expect(panel.root).toHaveCount(0);
    await open();
    await expect(panel.field('Title')).toHaveValue(initial);
  });
}

test('sticky actions suspend with the panel and resume with the stored preference', async ({
  page,
}) => {
  const index = new ResourceIndexPage(page, posts);
  const panel = new ResourcePanel(page);
  const options = new TableViewOptions(page);
  await index.goto();
  await options.open();
  await options.sticky('End', true);
  await options.close();
  const end = page.locator('th[data-column-key="laraloop:actions"]');
  await expect(end).toHaveCSS('position', 'sticky');
  await index.row('Foundation post 01').press('Enter');
  await expect(panel.root).toBeVisible();
  await expect(end).not.toHaveCSS('position', 'sticky');
  await expect(panel.root.locator('dd').first()).toHaveText(
    'Foundation post 01',
  );
  await options.open();
  await options.section('Sticky columns');
  await expect(options.column('End column')).toBeDisabled();
  await options.close();
  await panel.close();
  await expect(end).toHaveCSS('position', 'sticky');
});

test.describe('touch presentation', () => {
  test.use({
    viewport: { width: 390, height: 844 },
    hasTouch: true,
    isMobile: true,
  });
  test('row menu dismisses without opening the record and panel keeps its footer in the viewport', async ({
    page,
  }) => {
    const index = new ResourceIndexPage(page, posts);
    const panel = new ResourcePanel(page);
    await index.goto();
    const origin = page.url();
    const row = index.row('Foundation post 01');
    await expect(
      row.getByRole('button', { name: 'View', exact: true }),
    ).toHaveCount(0);
    const more = row.getByRole('button', { name: 'More actions', exact: true });
    await more.tap();
    const sheet = page.getByRole('dialog');
    await expect(sheet).toBeVisible();
    await expect(
      sheet.getByRole('button', { name: 'View', exact: true }),
    ).toBeVisible();
    // Tap the scrim above the short menu, independently of its opening animation.
    await page.touchscreen.tap(150, 100);
    await expect(sheet).toHaveCount(0);
    await expect(panel.root).toHaveCount(0);
    expect(page.url()).toBe(origin);
    await expect(
      row.getByRole('button', { name: 'Edit', exact: true }),
    ).toHaveText('Edit');
    await index.action('Edit', 'Foundation post 01');
    await expect(panel.field('Title')).toHaveValue('Foundation post 01');
    await expect(panel.saveButton).toBeInViewport();
    await expect(
      panel.root.getByRole('button', { name: 'Close', exact: true }),
    ).toBeInViewport();
    await panel.close();
    await expect(panel.root).toHaveCount(0);
    await index.select('Foundation post 01');
    await index.toolbar
      .getByRole('button', { name: 'Bulk actions', exact: true })
      .tap();
    await expect(sheet).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(index.selectionSummary).toHaveText('1 selected');
    expect(
      await page.evaluate(
        () => document.documentElement.scrollWidth <= innerWidth,
      ),
    ).toBe(true);
  });
});

test('PHP placement preserves renamed navigation, explicit positions and visible Related labels', async ({
  page,
  detailPage,
}) => {
  const index = new ResourceIndexPage(page, posts);
  const panel = new ResourcePanel(page);
  await index.goto();
  await expect(
    index.headerActions.getByRole('button', { name: 'New draft', exact: true }),
  ).toHaveText('New draft');
  await index.headerActions
    .getByRole('button', { name: 'Actions', exact: true })
    .click();
  await expect(
    page.getByRole('menuitem', { name: 'New draft', exact: true }),
  ).toHaveCount(0);
  await expect(
    page.getByRole('menuitem', { name: 'Open host', exact: true }),
  ).toHaveCount(1);
  await page.keyboard.press('Escape');
  const row = index.row('Foundation post 01');
  // PHP's renamed View preset remains inline and icon-only; Edit explicitly moves to the menu.
  await expect(
    row.getByRole('button', { name: 'View', exact: true }),
  ).toHaveText('');
  await expect(
    row.getByRole('button', { name: 'View', exact: true }).locator('svg'),
  ).toHaveCount(1);
  await expect(
    row.getByRole('button', { name: 'Edit', exact: true }),
  ).toHaveCount(0);
  await row.getByRole('button', { name: 'More actions', exact: true }).click();
  await expect(
    page.getByRole('menuitem', { name: 'Edit', exact: true }),
  ).toHaveCount(1);
  await expect(
    page.getByRole('menuitem', { name: 'View', exact: true }),
  ).toHaveCount(0);
  await page.keyboard.press('Escape');
  await index.select('Foundation post 01');
  await expect(
    index.toolbar.getByRole('button', {
      name: 'Feature selected',
      exact: true,
    }),
  ).toHaveCount(0);
  await index.toolbar
    .getByRole('button', { name: 'Bulk actions', exact: true })
    .click();
  await expect(
    page.getByRole('menuitem', { name: 'Feature selected', exact: true }),
  ).toHaveCount(1);
  await page.keyboard.press('Escape');
  await index.clearSelection();
  await page.goto(posts + '?sort=-title');
  await index.row('Related review A').press('Enter');
  await panel.root
    .getByRole('link', { name: 'Open full page', exact: true })
    .click();
  await detailPage.relation('Comments');
  const relation = new ResourceRelationPage(page);
  for (const label of ['View', 'Edit']) {
    const command = relation.rows
      .first()
      .getByRole('button', { name: label, exact: true });
    await expect(command).toHaveText(label);
    await expect(command.locator('svg')).toHaveCount(0);
    expect(
      await command.evaluate((el) => el.scrollWidth <= el.clientWidth),
    ).toBe(true);
  }
  await expect(
    relation.rows
      .first()
      .getByRole('button', { name: 'More actions', exact: true }),
  ).toHaveCount(0);
  await relation.rows
    .first()
    .getByRole('button', { name: 'Edit', exact: true })
    .click();
  await expect(panel.field('Comment')).toHaveValue('A Review comment 01');
});

test.describe('placement on touch', () => {
  test.use({
    viewport: { width: 390, height: 844 },
    hasTouch: true,
    isMobile: true,
  });
  test('explicit inline overrides and labelled menu commands dispatch once', async ({
    page,
  }) => {
    const index = new ResourceIndexPage(page, posts);
    const panel = new ResourcePanel(page);
    await index.goto();
    await expect(
      index.headerActions.getByRole('button', {
        name: 'New draft',
        exact: true,
      }),
    ).toHaveCount(0);
    await expect(
      index.headerActions.getByRole('button', { name: 'Create', exact: true }),
    ).toHaveCount(1);
    await index.action('New draft');
    const dialog = page.getByRole('dialog', { name: 'New draft', exact: true });
    await expect(
      dialog.getByRole('textbox', { name: 'Title', exact: true }),
    ).toBeVisible();
    await dialog.getByRole('button', { name: 'Cancel', exact: true }).click();
    const row = index.row('Foundation post 01');
    await expect(
      row.getByRole('button', { name: 'Edit', exact: true }),
    ).toHaveText('Edit');
    await expect(
      row.getByRole('button', { name: 'View', exact: true }),
    ).toHaveCount(0);
    await index.action('View', 'Foundation post 01');
    await expect(panel.root.locator('dd').first()).toHaveText(
      'Foundation post 01',
    );
    await panel.close();
    await index.select('Foundation post 01');
    await expect(
      index.toolbar.getByRole('button', {
        name: 'Feature selected',
        exact: true,
      }),
    ).toHaveText('Feature selected');
    await index.toolbar
      .getByRole('button', { name: 'Bulk actions', exact: true })
      .click();
    const sheet = page.getByRole('dialog');
    await expect(
      sheet.getByRole('button', { name: 'Feature selected', exact: true }),
    ).toHaveCount(0);
    await expect(
      sheet.getByRole('button', { name: 'Publish selected', exact: true }),
    ).toHaveCount(1);
    await page.keyboard.press('Escape');
    let writes = 0;
    page.on('request', (request) => {
      if (
        request.method() === 'POST' &&
        request.url().includes('/_actions/feature-selected')
      )
        writes++;
    });
    await index.bulkAction('Feature selected');
    await expect(
      index
        .row('Foundation post 01')
        .getByRole('cell', { name: 'Yes', exact: true }),
    ).toBeVisible();
    expect(writes).toBe(1);
  });
});

// Adaptive menus follow Astryx's compact-touch rule, independently of AppShell.
for (const scenario of [
  {
    name: 'desktop keyboard',
    width: 1280,
    height: 800,
    touch: false,
    sheet: false,
  },
  { name: 'narrow mouse', width: 390, height: 844, touch: false, sheet: false },
  { name: 'touch below md', width: 767, height: 800, touch: true, sheet: true },
  { name: 'touch at md', width: 768, height: 800, touch: true, sheet: false },
  {
    name: 'touch landscape',
    width: 1024,
    height: 499,
    touch: true,
    sheet: true,
  },
]) {
  test.describe(`adaptive action boundary: ${scenario.name}`, () => {
    test.use({
      viewport: { width: scenario.width, height: scenario.height },
      hasTouch: scenario.touch,
    });
    test('preserves selection and uses the same native boundary for table overlays', async ({
      page,
    }) => {
      const index = new ResourceIndexPage(page, posts);
      await index.goto();
      await index.select('Foundation post 01');
      const trigger = index.toolbar.getByRole('button', {
        name: 'Bulk actions',
        exact: true,
      });
      await trigger.focus();
      if (scenario.touch) await trigger.tap();
      else await trigger.press('Enter');
      if (scenario.sheet) await expect(page.getByRole('dialog')).toBeVisible();
      else {
        await expect(page.getByRole('dialog')).toHaveCount(0);
        await expect(page.getByRole('menu')).toBeVisible();
      }
      await page.keyboard.press('Escape');
      await expect(page.getByRole('dialog')).toHaveCount(0);
      await expect(page.getByRole('menu')).toHaveCount(0);
      await expect(trigger).toBeFocused();
      await expect(index.selectionSummary).toHaveText('1 selected');
      await index.clearSelection();
      const view = new TableViewOptions(page);
      await view.open();
      await expect(
        page.getByRole('dialog').locator('.astryx-bottom-sheet'),
      ).toHaveCount(scenario.sheet ? 1 : 0);
      await view.close();
      // AppShell hides quick filters on compact layouts, regardless of input type.
      if (scenario.width < 768) {
        await page
          .getByRole('button', { name: 'Show filters', exact: true })
          .click();
        await expect(
          page.getByRole('dialog', { name: 'Filters', exact: true }),
        ).toBeVisible();
        await expect(
          page.getByRole('dialog').locator('.astryx-bottom-sheet'),
        ).toHaveCount(scenario.sheet ? 1 : 0);
        await page.keyboard.press('Escape');
      }
    });
  });
}

test.describe('native PowerSearch draft', () => {
  test.use({ viewport: { width: 390, height: 844 }, hasTouch: true });
  test('Done commits all edits in one visit and Cancel preserves committed criteria', async ({
    page,
  }) => {
    const index = new ResourceIndexPage(page);
    await index.goto();
    const visits: string[] = [];
    await page.exposeFunction('recordTableVisit', (url: string) =>
      visits.push(url),
    );
    await page.evaluate(() => {
      document.addEventListener('inertia:before', (event) => {
        const visit = (event as CustomEvent<{ visit: { url: URL } }>).detail
          .visit;
        (
          window as unknown as { recordTableVisit: (url: string) => void }
        ).recordTableVisit(visit.url.href);
      });
    });
    await index.openSearchSheet();
    await index.sheetFilter('Status', 'Draft');
    await index.sheetFilter('Featured', 'No');
    expect(visits).toEqual([]);
    await discardAfterCanceledClose(page, index.searchSheet);
    expect(visits).toEqual([]);
    await index.openSearchSheet();
    await index.sheetFilter('Status', 'Published');
    await index.sheetFilter('Featured', 'Yes');
    await index.confirmSearchSheet();
    await expect
      .poll(() => index.criteria())
      .toEqual([
        {
          field: 'status',
          operator: 'is',
          value: { type: 'enum', value: 'published' },
        },
        {
          field: 'is_featured',
          operator: 'is',
          value: { type: 'enum', value: '1' },
        },
      ]);
    expect(visits).toHaveLength(1);
    const titles = await index.column('Title');
    const publishedTitles = Array.from(
      { length: 15 },
      (_, i) => `Foundation post ${String((i + 1) * 2).padStart(2, '0')}`,
    );
    await expect(titles).toHaveText(publishedTitles);
    const committed = page.url();
    await index.openSearchSheet();
    await index.searchSheet
      .getByRole('button', { name: 'Status is Published', exact: true })
      .click();
    await page
      .getByRole('dialog')
      .getByRole('radio', { name: 'Draft', exact: true })
      .check();
    await page
      .getByRole('dialog')
      .getByRole('button', { name: 'Cancel', exact: true })
      .click();
    await index.confirmSearchSheet();
    await expect(page).toHaveURL(committed);
    await expect(titles).toHaveText(publishedTitles);
    await index.openSearchSheet();
    await expect(
      index.searchSheet.getByRole('button', {
        name: 'Status is Published',
        exact: true,
      }),
    ).toBeVisible();
    await index.confirmSearchSheet();
    expect(visits).toHaveLength(1);
  });
});
