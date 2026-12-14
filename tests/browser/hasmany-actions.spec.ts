import type { Page } from '@playwright/test';
import type { ResourceDetailPage } from './pages/ResourceDetailPage';
import { ResourceIndexPage } from './pages/ResourceIndexPage';
import { ResourceRelationPage } from './pages/ResourceRelationPage';
import { test, expect } from './fixtures';

test.use({ seeder: 'HasManyActionsSeeder' });
const parentTitle =
  'Detail example with a long record key for responsive navigation and readable actions on narrow screens';

// Start from changed list criteria to prove that CRUD returns to the relation defaults.
async function openPaginatedRelation(
  page: Page,
  detailPage: ResourceDetailPage,
) {
  const index = new ResourceIndexPage(page, '/admin/related-posts');
  const relation = new ResourceRelationPage(page);
  await index.goto();
  await index.view(parentTitle);
  await detailPage.relation('Comments');
  await relation.sort('Comment');
  await expect(relation.rows.first()).toContainText('Comment 31');
  await relation.setPageSize(25);
  await expect(relation.rows).toHaveCount(25);
  await relation.next();
  await expect(relation.rows.first()).toContainText('Comment 06');
  return relation;
}

test('Create pins the parent, reveals validation and returns to the relation defaults after Save', async ({
  page,
  detailPage,
  formPage,
}) => {
  const relation = await openPaginatedRelation(page, detailPage);
  const origin = new URL(page.url());
  await relation.create();
  expect(new URL(page.url()).search).toBe('');
  await formPage.openTab('Post');
  await expect(formPage.relationInput('Post')).toBeDisabled();
  await expect(
    page.getByRole('button', { name: `Post ${parentTitle}`, exact: true }),
  ).toBeDisabled();
  await formPage.save();
  const body = page.getByRole('textbox', { name: 'Comment', exact: true });
  await expect(body).toBeFocused();
  await expect(formPage.tab('Content')).toHaveAttribute(
    'aria-selected',
    'true',
  );
  await body.fill('Created through HasMany');
  await formPage.openTab('Post');
  await expect(
    page.getByRole('button', { name: `Post ${parentTitle}`, exact: true }),
  ).toBeVisible();
  await formPage.save();
  await expect(page).toHaveURL(
    (url) => url.pathname === origin.pathname && url.search === '',
  );
  await expect(
    page.getByRole('region', { name: 'Notifications', exact: true }),
  ).toContainText('Saved');
  // The host defaults new comments to unapproved; the sibling tab proves the saved association.
  await detailPage.relation('Comments awaiting review');
  await expect(relation.rows).toContainText(['Created through HasMany']);
  await relation.view('Created through HasMany');
  await expect(detailPage.value('Comment')).toHaveText(
    'Created through HasMany',
  );
  await expect(detailPage.value('Approved')).toHaveText('No');
  // A View-only Table does not replace the child's Detail/Edit groups.
  await expect(detailPage.editLink).toHaveAttribute('data-variant', 'primary');
  await detailPage.edit();
  await formPage.view();
  await page.goto(origin.pathname);
  await detailPage.relation('Comments awaiting review');
  await expect(relation.rows).toContainText(['Created through HasMany']);
});

test('View and Edit preserve the relation through refresh, cancel, validation and Save', async ({
  page,
  detailPage,
  formPage,
}) => {
  const relation = await openPaginatedRelation(page, detailPage);
  const origin = new URL(page.url());
  await relation.view('Comment 06');
  await expect(detailPage.value('Comment')).toHaveText('Comment 06');
  await expect(
    page.getByRole('navigation', { name: 'Record navigation', exact: true }),
  ).toHaveCount(0);
  await detailPage.edit();
  await page.reload();
  await formPage.openTab('Post');
  await expect(formPage.relationInput('Post')).toBeDisabled();
  await expect(
    page.getByRole('button', { name: `Post ${parentTitle}`, exact: true }),
  ).toBeVisible();
  await formPage.cancel();
  await expect(page).toHaveURL(
    (url) => url.pathname === origin.pathname && url.search === '',
  );
  await relation.view('Comment 06');
  await detailPage.edit();
  const body = page.getByRole('textbox', { name: 'Comment', exact: true });
  await body.fill('');
  await formPage.openTab('Post');
  await formPage.save();
  await expect(body).toBeFocused();
  await body.fill('Comment 06 updated');
  await formPage.save();
  await expect(page).toHaveURL(
    (url) => url.pathname === origin.pathname && url.search === '',
  );
  await expect(
    page.getByRole('region', { name: 'Notifications', exact: true }),
  ).toContainText('Saved');
  await expect(
    relation.rows.filter({ hasText: 'Comment 06 updated' }),
  ).toHaveCount(1);
  await relation.view('Comment 06 updated');
  await detailPage.edit();
  await formPage.openTab('Post');
  await expect(
    page.getByRole('button', { name: `Post ${parentTitle}`, exact: true }),
  ).toBeVisible();
});

test('ordinary BelongsTo reports denied addition on the Field and retains entered values', async ({
  page,
  formPage,
}) => {
  await page.goto('/admin/comments/create');
  const body = page.getByRole('textbox', { name: 'Comment', exact: true });
  await body.fill('Kept after denied addition');
  await formPage.openTab('Post');
  await formPage.searchRelation('Post', 'Comments closed example');
  await formPage.chooseRelation('Comments closed example');
  await formPage.save();
  await expect(page).toHaveURL('/admin/comments/create');
  await expect(formPage.relationInput('Post')).toHaveAttribute(
    'aria-invalid',
    'true',
  );
  await expect(
    page
      .getByText('Comments are closed for featured posts.', { exact: true })
      .first(),
  ).toBeVisible();
  await expect(
    page.getByRole('button', {
      name: 'Post Comments closed example',
      exact: true,
    }),
  ).toBeVisible();
  await formPage.openTab('Content');
  await expect(body).toHaveValue('Kept after denied addition');
  await formPage.openTab('Post');
  await formPage.searchRelation('Post', 'Foundation post 30');
  await formPage.chooseRelation('Foundation post 30');
  await formPage.save();
  await expect(page).toHaveURL(/\/admin\/comments\/[\w-]+\/edit$/);
  await page.reload();
  await expect(body).toHaveValue('Kept after denied addition');
  await formPage.openTab('Post');
  await expect(
    page.getByRole('button', { name: 'Post Foundation post 30', exact: true }),
  ).toBeVisible();
});
