import { test, expect } from './fixtures';

test.use({ seeder: 'BelongsToSeeder' });
const create = '/admin/comments/create';

test('searches beyond the first candidates and saves the relation in Create and Edit', async ({
  page,
  formPage,
}) => {
  await page.goto(create);
  await page
    .getByRole('textbox', { name: 'Comment', exact: true })
    .fill('Browser relationship');
  await formPage.openTab('Post');
  const initial = page.waitForResponse(
    (response) =>
      response.url().includes('/_fields/post/options') && response.ok(),
  );
  await formPage.relationInput('Post').click();
  expect((await (await initial).json()).items).toHaveLength(10);
  await expect(page.getByRole('option')).toHaveCount(10);
  await expect(formPage.relationOption('Foundation post 30')).toHaveCount(0);
  await formPage.searchRelation('Post', 'Foundation post 30');
  await expect(formPage.relationOption('Foundation post 30')).toContainText(
    'published',
  );
  await formPage.relationInput('Post').press('Enter');
  await expect(
    page.getByRole('button', { name: 'Post Foundation post 30', exact: true }),
  ).toBeVisible();
  await formPage.save();
  await expect(page).toHaveURL(/\/admin\/comments\/[\w-]+\/edit$/);
  await page.reload();
  await expect(
    page.getByRole('textbox', { name: 'Comment', exact: true }),
  ).toHaveValue('Browser relationship');
  await formPage.openTab('Post');
  await expect(
    page.getByRole('button', { name: 'Post Foundation post 30', exact: true }),
  ).toBeVisible();
  await formPage.searchRelation('Post', 'Foundation post 28');
  await formPage.chooseRelation('Foundation post 28');
  await formPage.save();
  await expect(
    page
      .getByRole('region', { name: 'Notifications' })
      .getByText('Saved', { exact: true }),
  ).toBeVisible();
  await page.reload();
  await formPage.openTab('Post');
  await expect(
    page.getByRole('button', { name: 'Post Foundation post 28', exact: true }),
  ).toBeVisible();
});

test('Laravel errors preserve selection metadata and reveal the invalid tab with focus', async ({
  page,
  formPage,
}) => {
  await page.goto(create);
  await formPage.openTab('Post');
  await formPage.searchRelation('Post', 'Foundation post 30');
  await formPage.chooseRelation('Foundation post 30');
  await formPage.save();
  const body = page.getByRole('textbox', { name: 'Comment', exact: true });
  await expect(body).toBeFocused();
  await expect(formPage.tab('Content')).toHaveAttribute(
    'aria-selected',
    'true',
  );
  await body.fill('Kept after validation');
  await formPage.openTab('Post');
  await expect(
    page.getByRole('button', { name: 'Post Foundation post 30', exact: true }),
  ).toBeVisible();
  await formPage.clearRelation('Post');
  await formPage.openTab('Content');
  await formPage.save();
  await expect(formPage.tab('Post')).toHaveAttribute('aria-selected', 'true');
  await expect(formPage.relationInput('Post')).toBeFocused();
  await expect(formPage.relationInput('Post')).toHaveAttribute(
    'aria-invalid',
    'true',
  );
  await expect(
    page.getByText('The Post field is required.', { exact: true }).first(),
  ).toBeVisible();
  await formPage.searchRelation('Post', 'Foundation post 28');
  await formPage.chooseRelation('Foundation post 28');
  await formPage.openTab('Content');
  await expect(body).toHaveValue('Kept after validation');
  await formPage.save();
  await expect(page).toHaveURL(/\/admin\/comments\/[\w-]+\/edit$/);
});

test('an existing draft remains selected outside the candidate filter until replaced', async ({
  page,
  formPage,
}) => {
  await page.goto('/admin/comments/belongs-to-draft/edit');
  await formPage.openTab('Post');
  await expect(
    page.getByRole('button', { name: 'Post Foundation post 01', exact: true }),
  ).toBeVisible();
  await formPage.searchRelation('Post', 'Foundation post 01');
  await expect(
    page.getByRole('option', { name: 'No results found', exact: true }),
  ).toBeVisible();
  await formPage.relationInput('Post').press('Escape');
  await formPage.openTab('Content');
  await page
    .getByRole('textbox', { name: 'Comment', exact: true })
    .fill('Draft relation preserved');
  await formPage.save();
  await expect(
    page
      .getByRole('region', { name: 'Notifications' })
      .getByText('Saved', { exact: true }),
  ).toBeVisible();
  await page.reload();
  await formPage.openTab('Post');
  await expect(
    page.getByRole('button', { name: 'Post Foundation post 01', exact: true }),
  ).toBeVisible();
  await formPage.searchRelation('Post', 'Foundation post 30');
  await formPage.chooseRelation('Foundation post 30');
  await formPage.save();
  await expect(
    page
      .getByRole('region', { name: 'Notifications' })
      .getByText('Saved', { exact: true }),
  ).toBeVisible();
  await page.reload();
  await formPage.openTab('Post');
  await expect(
    page.getByRole('button', { name: 'Post Foundation post 30', exact: true }),
  ).toBeVisible();
});
