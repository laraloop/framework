import { test, expect } from './fixtures';
import { ResourceIndexPage } from './pages/ResourceIndexPage';
test.use({ seeder: 'TableQuerySeeder' });

test('criteria, SQL sort, pagination and Inertia history agree', async ({
  page,
  indexPage,
}) => {
  await expect((await indexPage.column('Title')).first()).toHaveText(
    'Atlas duplicate',
  );
  await indexPage.toggleFilters();
  await indexPage.search.focus();
  await indexPage.search.fill('Atlas');
  expect(new URL(page.url()).search).toBe('');
  await indexPage.search.press('Enter');
  await expect.poll(() => indexPage.criteria().length).toBe(1);
  await expect(indexPage.search).toBeFocused();
  await indexPage.next();
  await expect(await indexPage.column('Title')).toHaveText(['Atlas post 26']);
  await expect(
    page.getByRole('columnheader', { name: 'Title', exact: true }),
  ).toHaveAttribute('aria-sort', 'ascending');
  await page
    .getByRole('button', {
      name: 'Title',
      exact: true,
    })
    .click();
  await expect(page).toHaveURL(
    (url) =>
      url.searchParams.get('sort') === '-title' &&
      !url.searchParams.has('page'),
  );
  await expect((await indexPage.column('Title')).first()).toHaveText(
    'Atlas post 26',
  );
  await expect(
    page.getByRole('columnheader', { name: 'Title', exact: true }),
  ).toHaveAttribute('aria-sort', 'descending');
  await page
    .getByRole('button', {
      name: 'Title',
      exact: true,
    })
    .click();
  await expect((await indexPage.column('Title')).first()).toHaveText(
    'Atlas duplicate',
  );
  await indexPage.addFilter('Status');
  await expect(indexPage.apply).toBeDisabled();
  await page.getByRole('button', { name: 'Cancel', exact: true }).click();
  expect(indexPage.criteria()).toHaveLength(1);
  await indexPage.addFilter('Status');
  await indexPage.selectValue('Published');
  await expect(indexPage.rows).toHaveCount(18);
  expect(indexPage.criteria()).toHaveLength(2);
  const publishedURL = page.url();
  const titles = await indexPage.column('Title');
  const publishedTitles = Array.from({ length: 26 }, (_, i) => i + 1)
    .filter((number) => number % 3 !== 0)
    .map((number) =>
      number <= 2
        ? 'Atlas duplicate'
        : `Atlas post ${String(number).padStart(2, '0')}`,
    );
  await expect(titles).toHaveText(publishedTitles);
  await indexPage.editFilter('Status: is');
  await indexPage.operator('is one of');
  await page
    .getByRole('combobox', { name: 'Values', exact: true })
    .fill('Draft');
  await page.getByRole('option', { name: 'Draft', exact: true }).click();
  await page.getByRole('button', { name: 'Cancel', exact: true }).click();
  await expect(page).toHaveURL(publishedURL);
  await expect(indexPage.filterToken('Status: is').locator('..')).toContainText(
    'Published',
  );
  await expect(titles).toHaveText(publishedTitles);
  await indexPage.editFilter('Status: is');
  await indexPage.operator('is one of');
  await page
    .getByRole('combobox', { name: 'Values', exact: true })
    .fill('Draft');
  await page.getByRole('option', { name: 'Draft', exact: true }).click();
  await page
    .getByRole('combobox', { name: 'Values', exact: true })
    .fill('Published');
  await page.getByRole('option', { name: 'Published', exact: true }).click();
  await indexPage.apply.click();
  await expect(indexPage.rows).toHaveCount(25);
  expect(indexPage.criteria()[1].value.value).toEqual(['draft', 'published']);
  await page.reload();
  await indexPage.showAdvanced();
  await expect(indexPage.filterToken('Status: is one of')).toBeVisible();
  await page.goBack();
  await expect(page).toHaveURL(publishedURL);
  await expect(indexPage.rows).toHaveCount(18);
  await page.goForward();
  await expect(indexPage.rows).toHaveCount(25);
  await indexPage.removeFilter('Status: is one of');
  await expect.poll(() => indexPage.criteria().length).toBe(1);
  await indexPage.editFilter('Search: contains');
  await page
    .getByRole('textbox', { name: 'Value', exact: true })
    .fill('Atlas duplicate');
  await indexPage.apply.click();
  await expect(indexPage.rows).toHaveCount(2); // The identical foreign-owner record stays excluded.
  await indexPage.removeFilter('Search: contains');
  await expect.poll(() => indexPage.criteria().length).toBe(0);
});

test('consecutive confirmations preserve criteria while the earlier visit is pending', async ({
  page,
  indexPage,
}) => {
  let release!: () => void;
  const gate = new Promise<void>((resolve) => {
    release = resolve;
  });
  let captured!: () => void;
  const started = new Promise<void>((resolve) => {
    captured = resolve;
  });
  let count = 0;
  await page.route('**/admin/posts?*', async (route) => {
    if (++count === 1) {
      captured();
      await gate;
    }
    await route.continue();
  });
  try {
    await indexPage.addFilter('Atlas');
    await started;
    await indexPage.addFilter('Status');
    await indexPage.selectValue('Published');
    await expect(indexPage.rows).toHaveCount(18);
    expect(indexPage.criteria().map((condition) => condition.field)).toEqual([
      '__search',
      'status',
    ]);
  } finally {
    release();
  }
  await page.unrouteAll({ behavior: 'wait' });
  await expect(indexPage.rows).toHaveCount(18);
});

test('native dates, recoverable server errors and malformed document URLs', async ({
  page,
  indexPage,
}) => {
  await page.clock.setFixedTime(new Date('2026-10-22T12:00:00Z'));
  await indexPage.addFilter('Published on');
  await expect(indexPage.apply).toBeDisabled();
  await page
    .getByRole('button', { name: 'Open calendar', exact: true })
    .click();
  await page
    .getByRole('button', { name: 'Tuesday, October 20, 2026', exact: true })
    .click();
  await expect(indexPage.apply).toBeDisabled();
  expect(new URL(page.url()).search).toBe('');
  await page
    .getByRole('button', { name: 'Thursday, October 22, 2026', exact: true })
    .click();
  await expect(indexPage.apply).toBeEnabled();
  await indexPage.apply.click();
  await expect(indexPage.rows).toHaveCount(10);
  await expect(
    indexPage.searchField.getByRole('button', {
      name: /^Published on: between (date range|Oct 20\s*–\s*22, 2026)$/,
    }),
  ).toBeVisible();
  expect(indexPage.criteria()).toMatchObject([
    {
      field: 'published_on',
      operator: 'between',
      value: {
        type: 'date_range',
        value: {
          start: { unixSeconds: Date.UTC(2026, 9, 20) / 1000 },
          end: { unixSeconds: Date.UTC(2026, 9, 22) / 1000 },
        },
      },
    },
  ]);
  await indexPage.editFilter('Published on: between');
  await indexPage.operator('is null'); // Native empty operators confirm immediately.
  await expect(indexPage.rows).toHaveCount(6);
  await indexPage.removeFilter('Published on: is null');
  await expect(indexPage.rows).toHaveCount(25);
  const invalid = [
    {
      field: 'status',
      operator: 'is',
      value: { type: 'enum', value: 'unknown' },
      isReadOnly: true,
    },
  ];
  await page.goto(
    `/admin/posts?${new URLSearchParams({ filters: JSON.stringify(invalid) })}`,
  );
  await expect(
    page
      .getByRole('main')
      .getByText('Status: The selected Status is invalid.', { exact: true }),
  ).toBeVisible();
  await expect(page.getByRole('table')).toHaveCount(0);
  await expect(page.getByText('No records yet', { exact: true })).toHaveCount(
    0,
  );
  await indexPage.editFilter('Status: is');
  await indexPage.selectValue('Published');
  await expect(indexPage.rows).toHaveCount(18);
  await page.goto('/admin/posts?filters=%7B');
  await expect(
    page
      .getByRole('main')
      .getByText(
        'These criteria cannot be displayed. Reset criteria to recover.',
        { exact: true },
      ),
  ).toBeVisible();
  await expect(page.getByRole('table')).toHaveCount(0);
  expect(new URL(page.url()).searchParams.get('filters')).toBe('{');
  await page
    .getByRole('button', { name: 'Reset criteria', exact: true })
    .click();
  await expect(page).toHaveURL('/admin/posts');
  await indexPage.addFilter('Nothing matches');
  await expect(page.getByText('No results', { exact: true })).toBeVisible();
  await expect(
    page.getByRole('button', { name: 'Reset criteria', exact: true }),
  ).toHaveCount(0);
});

test('segmented custom filter keeps native confirmation, summary and mobile keyboard access', async ({
  page,
}) => {
  await page.setViewportSize({ width: 390, height: 844 });
  const extended = new ResourceIndexPage(page, '/admin/extended-posts');
  await extended.goto();
  await extended.addFilter('Status');
  const draft = extended.segmentedOption('Draft');
  await expect(draft).toBeFocused();
  await draft.press('Space');
  expect(new URL(page.url()).search).toBe('');
  await page.getByRole('button', { name: 'Cancel', exact: true }).click();
  await expect(extended.search).toBeFocused();
  await extended.addFilter('Status');
  await draft.press('Space');
  await extended.apply.click();
  await expect(extended.rows).toHaveCount(9);
  expect(extended.criteria()[0].value).toEqual({
    type: 'custom',
    value: '"draft"',
  });
  await extended.editFilter('Status: is');
  await draft.press('ArrowRight');
  await expect(
    page.getByRole('radio', { name: 'Published', exact: true }),
  ).toBeChecked();
  await extended.apply.click();
  await expect(extended.rows).toHaveCount(18);
  await expect(extended.filterToken('Status: is').locator('..')).toContainText(
    'Published',
  );
  expect(
    await page.evaluate(
      () => document.documentElement.scrollWidth <= window.innerWidth,
    ),
  ).toBe(true);
  await page.screenshot({
    path: test.info().outputPath('table-query-mobile.png'),
    fullPage: true,
  });
  await extended.removeFilter('Status: is');
  await expect(extended.rows).toHaveCount(25);
  expect(extended.criteria()).toHaveLength(0);
});

test('custom quick filter shares PowerSearch criteria and clears only its field in mobile overflow', async ({
  page,
}) => {
  const extended = new ResourceIndexPage(page, '/admin/extended-posts');
  await extended.goto();
  await extended.quickValue('Featured', 'No');
  const featured = {
    field: 'is_featured',
    operator: 'is',
    value: { type: 'enum', value: '0' },
  };
  await expect.poll(() => extended.criteria()).toEqual([featured]);
  await extended.segmentedOption('Draft').click();
  await expect(extended.rows).toHaveCount(5);
  const draftCriteria = extended.criteria();
  expect(draftCriteria).toEqual([
    featured,
    {
      field: 'status',
      operator: 'is',
      value: { type: 'custom', value: '"draft"' },
    },
  ]);
  await extended.editFilter('Status: is');
  await expect(extended.segmentedOption('Draft')).toBeChecked();
  await extended.segmentedOption('Draft').press('ArrowRight');
  expect(extended.criteria()).toEqual(draftCriteria);
  await page.getByRole('button', { name: 'Cancel', exact: true }).click();
  await expect(extended.rows).toHaveCount(5);
  await extended.editFilter('Status: is');
  await extended.segmentedOption('Published').click();
  await extended.apply.click();
  await expect(extended.rows).toHaveCount(9);
  expect(extended.criteria()).toEqual([
    featured,
    {
      field: 'status',
      operator: 'is',
      value: { type: 'custom', value: '"published"' },
    },
  ]);
  await extended.toggleFilters();
  await expect(extended.segmentedOption('Published')).toBeChecked();
  await page.setViewportSize({ width: 390, height: 844 });
  const trigger = page.getByRole('button', {
    name: 'Show filters',
    exact: true,
  });
  await trigger.click();
  await expect(extended.segmentedOption('Published')).toBeChecked();
  await extended.segmentedOption('Published').press('ArrowLeft');
  await expect.poll(() => extended.criteria()).toEqual(draftCriteria);
  await extended.clearQuickFilter('Status');
  await expect.poll(() => extended.criteria()).toEqual([featured]);
  await expect(extended.segmentedOption('Draft')).not.toBeChecked();
  await expect(extended.quickFilter('Featured')).toHaveText('No');
  // A narrow mouse viewport retains the native popover.
  await extended.quickFilter('Featured').press('Escape');
  await expect(trigger).toBeFocused();
  await expect(extended.rows).toHaveCount(14);
});
