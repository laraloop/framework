import { test, expect } from './fixtures';
import { ResourceIndexPage } from './pages/ResourceIndexPage';
test('real index, pagination and detail', async ({
  page,
  indexPage,
  detailPage,
}) => {
  await expect(indexPage.rows).toHaveCount(25);
  await expect((await indexPage.column('Title')).first()).toHaveText(
    'Foundation post 01',
  );
  await indexPage.next();
  await expect(indexPage.rows).toHaveCount(5);
  await expect((await indexPage.column('Title')).last()).toHaveText(
    'Foundation post 30',
  );
  await indexPage.view('Foundation post 30');
  await expect(detailPage.values).toHaveText([
    'Foundation post 30',
    'Published',
    '22 October 2026',
    'Yes',
  ]);
  await page
    .getByRole('group', { name: 'Page actions', exact: true })
    .getByRole('button', { name: 'Actions', exact: true })
    .click();
  await expect(
    page.getByRole('menuitem', { name: 'Edit', exact: true }),
  ).toBeVisible();
  await page.keyboard.press('Escape');
  await expect(
    page.locator('script[src*="/build/assets/"]').first(),
  ).toBeAttached();
});
test('create and edit with server errors, focus, false and cleared date', async ({
  page,
  indexPage,
  formPage,
  detailPage,
}) => {
  await indexPage.create();
  await formPage.setFeatured(true);
  await formPage.selectStatus('Published');
  await formPage.setDate('2026-10-22');
  await formPage.save();
  await expect(
    page.getByText('The Title field is required.', { exact: true }).first(),
  ).toBeVisible();
  await expect(page.locator('.astryx-banner')).toHaveCount(1);
  await expect(formPage.title).toBeFocused();
  await expect(formPage.featured).toBeChecked();
  await expect(formPage.date).toHaveValue('2026-10-22');
  await formPage.fillTitle('  Browser post  ');
  await formPage.save();
  await expect(page).toHaveURL(/\/admin\/posts\/\d+\/edit$/);
  await expect(formPage.title).toHaveValue('Browser post');
  await expect(
    page
      .getByRole('region', { name: 'Notifications' })
      .getByText('Saved', { exact: true }),
  ).toHaveCount(1);
  await page
    .getByRole('button', { name: 'Dismiss notification', exact: true })
    .click();
  await formPage.fillTitle('  Updated browser post  ');
  await formPage.setFeatured(false);
  await formPage.clearDate();
  await formPage.save();
  await expect(
    page
      .getByRole('region', { name: 'Notifications' })
      .getByText('Saved', { exact: true }),
  ).toHaveCount(1);
  await expect(formPage.title).toHaveValue('Updated browser post');
  await page.reload();
  await expect(formPage.featured).not.toBeChecked();
  await expect(formPage.date).toHaveValue('');
  await formPage.view();
  await expect(detailPage.values).toHaveText([
    'Updated browser post',
    'Published',
    '—',
    'No',
  ]);
  // Different record means a distinct Form instance.
  await detailPage.index();
  await indexPage.view('Foundation post 02');
  await detailPage.edit();
  await expect(formPage.title).toHaveValue('Foundation post 02');
  await expect(formPage.featured).toBeChecked();
});
test.describe('empty dataset', () => {
  test.use({ account: 'empty' });
  test('native empty state', async ({ page, indexPage }) => {
    await expect(indexPage.emptyState).toContainText(
      'Records will appear here when they are available.',
    );
    await expect(indexPage.emptyState.getByRole('button')).toHaveCount(0);
    await expect(
      page.getByText('No records yet', { exact: true }),
    ).toBeVisible();
    await expect(
      page.getByRole('navigation', { name: 'Pagination', exact: true }),
    ).toHaveCount(0);
    await expect(
      page.locator('th[data-column-key="laraloop:actions"]'),
    ).toHaveCount(0);
  });
});
test.describe('reader', () => {
  test.use({ account: 'reader' });
  test('readable detail without edit links', async ({
    page,
    indexPage,
    detailPage,
  }) => {
    await expect(
      page.getByRole('link', { name: 'Create', exact: true }),
    ).toHaveCount(0);
    await indexPage.view('Read-only post');
    await expect(detailPage.values).toHaveText([
      'Read-only post',
      'Published',
      '21 October 2026',
      'Yes',
    ]);
    await expect(detailPage.editLink).toHaveCount(0);
  });
});
test('local extension, narrow viewport and separate host frontend', async ({
  page,
  formPage,
  detailPage,
}) => {
  await page.setViewportSize({ width: 390, height: 844 });
  const extended = new ResourceIndexPage(page, '/admin/extended-posts');
  await extended.goto();
  await extended.create();
  await expect(
    page.getByText('A local extension using the same field contract.'),
  ).toBeVisible();
  await expect(formPage.title).toHaveJSProperty('tagName', 'TEXTAREA');
  await formPage.fillTitle('Local extension browser post');
  await formPage.save();
  await expect(page).toHaveURL(/\/admin\/extended-posts\/\d+\/edit$/);
  await formPage.view();
  await expect(detailPage.values.first()).toHaveText(
    'Local extension browser post',
  );
  expect(
    await page.evaluate(
      () => document.documentElement.scrollWidth <= window.innerWidth,
    ),
  ).toBe(true);
  await page.screenshot({
    path: 'apps/playground/storage/app/foundation-mobile.png',
    fullPage: true,
  });
  await page.goto('/host');
  await expect(
    page.getByRole('heading', { name: 'Playground host' }),
  ).toBeVisible();
  await page.getByRole('link', { name: 'Open administration' }).click();
  await expect(
    page.getByRole('heading', { name: 'Posts', exact: true }),
  ).toBeVisible();
});

test('lost session opens the host login document and returns to the intended form', async ({
  page,
  indexPage,
  formPage,
}) => {
  await page.context().clearCookies();
  await indexPage.create();
  await expect(page).toHaveURL('/login');
  await expect(
    page.getByRole('heading', { name: 'Laraloop Playground', exact: true }),
  ).toBeVisible();
  await expect(page.locator('iframe')).toHaveCount(0);
  await page.getByLabel('Email', { exact: true }).fill('editor@example.test');
  await page.getByLabel('Password', { exact: true }).fill('password');
  await page.getByRole('button', { name: 'Sign in', exact: true }).click();
  await expect(page).toHaveURL('/admin/posts/create');
  await expect(formPage.title).toHaveValue('');
});
