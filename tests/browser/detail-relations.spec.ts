import { ActionDialog } from './pages/ActionDialog';
import { ResourceIndexPage } from './pages/ResourceIndexPage';
import { ResourceRelationPage } from './pages/ResourceRelationPage';
import { test, expect } from './fixtures';

test('flat and structured Detail share entry semantics and reflow on mobile', async ({
  page,
  indexPage,
  detailPage,
}) => {
  await indexPage.view('Foundation post 02');
  await expect(detailPage.values).toHaveText([
    'Foundation post 02',
    'Published',
    '22 October 2026',
    'Yes',
  ]);
  await expect(detailPage.value('Status')).toHaveText('Published');
  const key = new URL(page.url()).pathname.split('/').at(-1);
  await page.goto(`/admin/extended-posts/${key}`);
  await expect(detailPage.values).toHaveText([
    'Foundation post 02',
    'Published',
    '22 October 2026',
    'Yes',
  ]);
  const content = page.getByRole('heading', { name: 'Content', exact: true });
  const publication = page.getByRole('heading', {
    name: 'Publication',
    exact: true,
  });
  await expect(
    page.getByText('Post content information', { exact: true }),
  ).toBeVisible();
  await page.setViewportSize({ width: 1280, height: 800 });
  await expect
    .poll(async () =>
      Math.abs(
        (await content.boundingBox())!.y - (await publication.boundingBox())!.y,
      ),
    )
    .toBeLessThan(1);
  await page.setViewportSize({ width: 390, height: 844 });
  await expect
    .poll(
      async () =>
        (await publication.boundingBox())!.y - (await content.boundingBox())!.y,
    )
    .toBeGreaterThan(50);
  expect(
    await page.evaluate(
      () => document.documentElement.scrollWidth <= innerWidth,
    ),
  ).toBe(true);
});

const relatedIndex = '/_browser/panel/related-posts';
const parentTitle =
  'Detail example with a long record key for responsive navigation and readable actions on narrow screens';

test.describe('related records', () => {
  test.use({ seeder: 'DetailRelationsSeeder' });
  for (const width of [1280, 390]) {
    test(`keyboard record navigation preserves filtered history at ${width}px`, async ({
      page,
      detailPage,
    }) => {
      await page.setViewportSize({ width, height: 844 });
      const index = new ResourceIndexPage(page, relatedIndex);
      const relation = new ResourceRelationPage(page);
      const tab = (name: string) =>
        relation.navigation.getByRole('link', { name, exact: true });
      await index.goto();
      await index.simpleSearch.fill('Detail example');
      await index.simpleSearch.press('Enter');
      await expect(index.rows).toHaveCount(1);
      const filteredUrl = page.url();
      await index.view(parentTitle);
      const detailUrl = page.url();
      await tab('Details').focus();
      await page.keyboard.press('ArrowRight');
      await expect(tab('Comments')).toBeFocused();
      await page.keyboard.press('Enter');
      await expect(relation.rows).toHaveCount(10);
      await expect(tab('Comments')).toHaveAttribute('aria-current', 'true');
      const commentsUrl = page.url();
      // Inertia may drop focus on a visit. Start the next step from the active link.
      await tab('Comments').focus();
      await page.keyboard.press('ArrowRight');
      await expect(tab('Attachment metadata')).toBeFocused();
      await page.keyboard.press('Enter');
      await expect(relation.rows).toHaveCount(2);
      await expect(tab('Attachment metadata')).toHaveAttribute(
        'aria-current',
        'true',
      );
      await page.goBack();
      await expect(page).toHaveURL(commentsUrl);
      await expect(tab('Comments')).toHaveAttribute('aria-current', 'true');
      await page.goBack();
      await expect(page).toHaveURL(detailUrl);
      await expect(tab('Details')).toHaveAttribute('aria-current', 'true');
      await expect(detailPage.value('Title')).toHaveText(parentTitle);
      await page.goBack();
      await expect(page).toHaveURL(filteredUrl);
      await expect(index.simpleSearch).toHaveValue('Detail example');
      await expect(index.rows).toHaveCount(1);
      await page.goForward();
      await expect(page).toHaveURL(detailUrl);
      await expect(tab('Details')).toHaveAttribute('aria-current', 'true');
    });
  }

  test('a completed record visit does not reclaim focus moved during loading', async ({
    page,
  }) => {
    const index = new ResourceIndexPage(page, relatedIndex);
    const relation = new ResourceRelationPage(page);
    await index.goto();
    await index.view(parentTitle);
    const comments = relation.navigation.getByRole('link', {
      name: 'Comments',
      exact: true,
    });
    let release!: () => void;
    let started!: () => void;
    const pending = new Promise<void>((resolve) => {
      release = resolve;
    });
    const requested = new Promise<void>((resolve) => {
      started = resolve;
    });
    await page.route('**/comments', async (route) => {
      const response = await route.fetch();
      started();
      await pending;
      await route.fulfill({ response });
    });
    try {
      await comments.press('Enter');
      await requested;
      const details = relation.navigation.getByRole('link', {
        name: 'Details',
        exact: true,
      });
      await details.focus();
      await expect(details).toBeFocused();
      release();
      await expect(relation.rows).toHaveCount(10);
      await expect(comments).toHaveAttribute('aria-current', 'true');
      await expect(comments).not.toBeFocused();
    } finally {
      release();
      await page.unrouteAll({ behavior: 'wait' });
    }
  });

  test('URL, sorting, pagination, tabs and child View keep distinct datasets', async ({
    page,
    detailPage,
  }) => {
    const index = new ResourceIndexPage(page, relatedIndex);
    const relation = new ResourceRelationPage(page);
    await index.goto();
    await index.view(parentTitle);
    const parentUrl = new URL(page.url()).pathname;
    await detailPage.relation('Comments');
    await expect(relation.rows).toHaveCount(10);
    await expect(relation.rows.first()).toContainText('Comment 01');
    await expect(
      relation.rows
        .filter({ hasText: 'Comment 02' })
        .getByRole('link', { name: 'View', exact: true }),
    ).toHaveCount(0);
    await expect(page.getByRole('checkbox')).toHaveCount(11);
    await expect(
      page.getByRole('textbox', { name: 'Search', exact: true }),
    ).toBeVisible();
    await expect(
      page.getByRole('button', { name: 'View options', exact: true }),
    ).toBeVisible();
    await expect(
      page
        .locator('tbody')
        .getByRole('button', { name: 'More actions', exact: true }),
    ).toHaveCount(10);
    await expect(
      page.locator('tbody').getByRole('link', { name: 'Edit', exact: true }),
    ).toHaveCount(10);
    await relation.sort('Comment');
    await expect(relation.rows.first()).toContainText('Comment 31');
    await relation.next();
    await expect(relation.rows.first()).toContainText('Comment 21');
    expect(new URL(page.url()).searchParams.get('sort')).toBe('-body');
    await relation.setPageSize(25);
    await expect(relation.rows).toHaveCount(25);
    await expect(relation.rows.first()).toContainText('Comment 31');
    expect(new URL(page.url()).searchParams.has('page')).toBe(false);
    await relation.next();
    await expect(relation.rows).toHaveCount(6);
    const pageTwo = page.url();
    await page.reload();
    await expect(relation.rows).toHaveCount(6);
    await detailPage.relation('Attachment metadata');
    await expect(relation.rows).toHaveCount(2);
    await expect(relation.rows.first()).toContainText('Editorial notes.txt');
    expect(new URL(page.url()).search).toBe('');
    await page.goBack();
    await expect(page).toHaveURL(pageTwo);
    await expect(relation.rows).toHaveCount(6);
    await page.goForward();
    await expect(relation.rows).toHaveCount(2);
    await detailPage.relation('Comments');
    await expect(relation.rows).toHaveCount(10);
    expect(new URL(page.url()).search).toBe('');
    await relation.view('Comment 01');
    await expect(page).toHaveURL(parentUrl + '/comments/comment-01');
    await expect(detailPage.value('Comment')).toContainText('Comment 01');
    await page.goBack();
    await expect(page).toHaveURL(parentUrl + '/comments');
    await expect(relation.rows).toHaveCount(10);
    await page.goto(parentUrl + '/comments?per_page=25&page=2&sort=-body');
    await expect(relation.rows).toHaveCount(6);
    await expect(relation.rows.first()).toContainText('Comment 06');
    await expect(
      page.getByText('Outside child scope', { exact: true }),
    ).toHaveCount(0);
    await expect(
      page.getByText('Another parent comment', { exact: true }),
    ).toHaveCount(0);
  });

  test('mobile recovery, keyboard tabs and parent commands remain reachable', async ({
    page,
    detailPage,
  }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    const index = new ResourceIndexPage(page, relatedIndex);
    const relation = new ResourceRelationPage(page);
    await index.goto();
    await index.view(parentTitle);
    const parentUrl = new URL(page.url()).pathname;
    await page.goto(parentUrl + '/comments?sort=unknown');
    await expect(
      page.getByRole('heading', {
        name: 'Correct the criteria to display records.',
        exact: true,
      }),
    ).toBeVisible();
    await expect(page.getByRole('table')).toHaveCount(0);
    const title = page.getByRole('heading', { level: 1 });
    const actions = page.getByRole('group', {
      name: 'Page actions',
      exact: true,
    });
    await expect(title).toBeVisible();
    const heading = (await title.boundingBox())!;
    const commands = (await actions.boundingBox())!;
    expect(heading.height).toBeGreaterThan(20);
    expect(
      Math.abs(
        heading.y + heading.height / 2 - commands.y - commands.height / 2,
      ),
    ).toBeLessThan(2);
    expect(commands.x + commands.width).toBeLessThanOrEqual(390);
    expect(
      await page.evaluate(
        () => document.documentElement.scrollWidth <= innerWidth,
      ),
    ).toBe(true);
    await relation.reset();
    await expect(relation.rows).toHaveCount(10);
    const emptyTab = relation.navigation.getByRole('link', {
      name: 'Comments awaiting review',
      exact: true,
    });
    await emptyTab.focus();
    await expect(emptyTab).toBeFocused();
    await emptyTab.press('Enter');
    await expect(
      page.getByRole('heading', { name: 'No related records', exact: true }),
    ).toBeVisible();
    await expect(
      page.getByRole('link', { name: 'Create', exact: true }),
    ).toHaveCount(0);
    await expect(page.getByRole('tablist')).toHaveCount(0);
    await expect(
      relation.navigation.getByRole('link', {
        name: 'Comments awaiting review',
        exact: true,
      }),
    ).toHaveAttribute('aria-current', 'true');
    await detailPage.relation('Attachment metadata');
    await expect(relation.rows).toHaveCount(2);
    await new ActionDialog(page).openFromHeader('Feature');
    await expect(page).toHaveURL(parentUrl);
    await expect(detailPage.value('Featured')).toHaveText('Yes');
    await expect(
      page.getByRole('region', { name: 'Notifications', exact: true }),
    ).toContainText('Post updated.');
    await expect(page.getByRole('heading', { level: 1 })).toBeFocused();
  });
});
