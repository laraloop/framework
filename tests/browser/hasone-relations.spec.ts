import type { Page } from '@playwright/test';
import { test, expect } from './fixtures';
import { ResourceIndexPage } from './pages/ResourceIndexPage';
import { ResourceDetailPage } from './pages/ResourceDetailPage';
import { AppShell } from './pages/AppShell';

test.use({ seeder: 'HasOneRelationsSeeder' });

async function openProfile(page: Page, author: string) {
  const authors = new ResourceIndexPage(page, '/admin/relation-users');
  await authors.goto();
  await authors.view(author);
  await new ResourceDetailPage(page).relation('Profile');
  return new URL(page.url()).pathname;
}

test('Profile Detail is a canonical tab with parent navigation and the ordinary Resource content', async ({
  page,
  detailPage,
}) => {
  const url = await openProfile(page, 'Avery Profile');
  await expect(detailPage.value('Author')).toHaveText('Avery Profile');
  await expect(detailPage.value('Job title')).toHaveText('Editorial designer');
  await expect(page.getByRole('table')).toHaveCount(0);
  const header = await page.getByRole('heading', { level: 1 }).innerText();
  await detailPage.relation('Details');
  await expect(detailPage.value('name')).toHaveText('Avery Profile');
  await page.goBack();
  await expect(page).toHaveURL(url);
  await page.reload();
  await expect(page.getByRole('heading', { level: 1 })).toHaveText(header);
  await expect(detailPage.value('Job title')).toHaveText('Editorial designer');
  const profiles = new ResourceIndexPage(page, '/admin/profiles');
  await profiles.goto();
  await profiles.view('Editorial designer');
  await expect(detailPage.value('Author')).toHaveText('Avery Profile');
  await expect(detailPage.value('Biography')).toContainText('A profile shared');
});

test('Empty Profile Create fixes Author, keeps invalid values, and returns without Table criteria', async ({
  page,
  formPage,
  detailPage,
}) => {
  const url = await openProfile(page, 'Morgan Empty Profile');
  await expect(
    page.getByText('There is no related record yet.', { exact: true }),
  ).toBeVisible();
  await page.getByRole('link', { name: 'Create', exact: true }).click();
  await expect(formPage.relationInput('Author')).toBeDisabled();
  // Astryx renders a disabled, non-editable token as text, without a button.
  await expect(
    page.locator('.astryx-token').filter({ hasText: 'Morgan Empty Profile' }),
  ).toBeVisible();
  await expect(
    page.getByRole('button', { name: 'Morgan Empty Profile', exact: true }),
  ).toHaveCount(0);
  await page
    .getByRole('textbox', { name: 'Biography', exact: true })
    .fill('Kept after validation');
  await formPage.save();
  const title = page.getByRole('textbox', { name: 'Job title', exact: true });
  await expect(title).toBeFocused();
  await expect(
    page.getByRole('textbox', { name: 'Biography', exact: true }),
  ).toHaveValue('Kept after validation');
  await title.fill('New profile');
  await formPage.cancel();
  await expect(page).toHaveURL(url);
  await expect(
    page.getByText('There is no related record yet.', { exact: true }),
  ).toBeVisible();
  await page.getByRole('link', { name: 'Create', exact: true }).click();
  await title.fill('Research editor');
  await formPage.save();
  await expect(page).toHaveURL(url);
  await expect(detailPage.value('Author')).toHaveText('Morgan Empty Profile');
  await expect(detailPage.value('Job title')).toHaveText('Research editor');
  await page.reload();
  await expect(
    page.getByRole('link', { name: 'Create', exact: true }),
  ).toHaveCount(0);
  await openProfile(page, 'Avery Profile');
  await expect(detailPage.value('Job title')).toHaveText('Editorial designer');
});

test('Edit reuses Resource Form, Cancel and error focus, and keeps the same parent', async ({
  page,
  formPage,
  detailPage,
}) => {
  const url = await openProfile(page, 'Avery Profile');
  await detailPage.editRelation('Profile');
  const editUrl = new URL(page.url()).pathname;
  const title = page.getByRole('textbox', { name: 'Job title', exact: true });
  await expect(title).toHaveValue('Editorial designer');
  await expect(formPage.relationInput('Author')).toBeDisabled();
  await title.fill('Unsaved draft');
  await formPage.cancel();
  await expect(page).toHaveURL(url);
  await expect(detailPage.value('Job title')).toHaveText('Editorial designer');
  await page.goto(editUrl);
  await title.fill('');
  await formPage.save();
  await expect(title).toBeFocused();
  await title.fill('Senior designer');
  await formPage.save();
  await expect(page).toHaveURL(url);
  await expect(detailPage.value('Job title')).toHaveText('Senior designer');
  await expect(detailPage.value('Author')).toHaveText('Avery Profile');
  await detailPage.editRelation('Profile');
  await expect(page).toHaveURL(editUrl);
});

test('Compact Light/Dark has usable Detail, keyboard navigation and empty Create', async ({
  page,
  detailPage,
}) => {
  await page.setViewportSize({ width: 390, height: 844 });
  const url = await openProfile(page, 'Avery Profile');
  const empty = await openProfile(page, 'Morgan Empty Profile');
  for (const mode of ['Light', 'Dark'] as const) {
    await new AppShell(page).mode(mode);
    await page.goto(url);
    await expect(detailPage.value('Job title')).toHaveText(
      'Editorial designer',
    );
    const edit = page.getByRole('link', { name: 'Edit', exact: true });
    await expect(edit).toBeInViewport();
    await edit.focus();
    await page.keyboard.press('Enter');
    await expect(
      page.getByRole('button', { name: 'Save', exact: true }),
    ).toBeInViewport();
    await page
      .getByRole('link', { name: 'Cancel', exact: true })
      .press('Enter');
    await expect(page).toHaveURL(url);
    await page.goto(empty);
    await expect(
      page.getByRole('link', { name: 'Create', exact: true }),
    ).toBeInViewport();
    expect(
      await page.evaluate(() => document.documentElement.scrollWidth),
    ).toBeLessThanOrEqual(391);
    await page.screenshot({
      path: `test-results/hasone-${mode.toLowerCase()}.png`,
    });
  }
});

test.describe('Read-only access', () => {
  test.use({ account: 'reader' });
  test('Reader can consult Profile but direct Edit is denied', async ({
    page,
    detailPage,
  }) => {
    const url = await openProfile(page, 'Avery Profile');
    await expect(detailPage.value('Job title')).toHaveText(
      'Editorial designer',
    );
    await expect(
      page.getByRole('link', { name: 'Edit', exact: true }),
    ).toHaveCount(0);
    const profiles = new ResourceIndexPage(page, '/admin/profiles');
    await profiles.goto();
    await profiles.view('Editorial designer');
    const key = new URL(page.url()).pathname.split('/').pop();
    const denied = await page.request.get(`${url}/${key}/edit`);
    expect(denied.status()).toBe(403);
    expect(await denied.text()).not.toContain('Editorial designer');
  });
});
