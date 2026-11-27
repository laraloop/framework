import { AppShell } from './pages/AppShell';
import { test, expect } from './fixtures';
import { AccountPage } from './pages/AccountPage';
import { AuthenticationPage } from './pages/AuthenticationPage';

test.use({ seeder: 'AccountSettingsSeeder' });

test('Account links mount one Form, reveal its error tab and save Work without retaining drafts', async ({
  page,
}) => {
  await page.setViewportSize({ width: 1440, height: 900 });
  const account = new AccountPage(page);
  await page.goto('/account-custom/posts');
  await new AppShell(page).account();
  await expect(page).toHaveURL('/account-custom/account/profile');
  await expect(account.language).toHaveCount(0);
  await expect(account.password).toHaveCount(0);
  await account.contact();
  await account.profile.getByLabel('Email', { exact: true }).fill('invalid');
  await account.personal();
  await account.save(account.profile);
  await expect(
    account.profile.getByLabel('Email', { exact: true }),
  ).toBeFocused();
  await expect(
    account.profile.getByText(
      'The Email field must be a valid email address.',
      { exact: true },
    ),
  ).toBeVisible();
  await account.profile
    .getByLabel('Email', { exact: true })
    .fill('editor@example.test');
  await account.personal();
  await account.profile
    .getByLabel('Name', { exact: true })
    .fill('Account editor');
  // AccountForm applies maxWidth to the direct VStack, not the form or an input.
  const profileWidth = (await account.profile
    .locator(':scope > div')
    .boundingBox())!.width;
  expect((await account.profile.boundingBox())!.width).toBeGreaterThan(640);
  expect(profileWidth).toBeLessThanOrEqual(640);
  await account.profile.getByLabel('Name', { exact: true }).press('Enter');
  await expect(
    page
      .getByRole('region', { name: 'Notifications' })
      .getByText('Profile saved', { exact: true }),
  ).toBeVisible();
  await account.openForm('work');
  await expect(account.profile).toHaveCount(0);
  const company = account.work.getByLabel('Company', { exact: true });
  const workWidth = (await account.work.locator(':scope > div').boundingBox())!
    .width;
  expect(workWidth).toBeGreaterThan(640);
  expect(workWidth).toBeGreaterThan(profileWidth);
  const testInfo = test.info();
  await testInfo.attach('form-widths', {
    body: JSON.stringify({ profileWidth, workWidth }),
    contentType: 'application/json',
  });
  await company.fill('Saved Studio');
  await account.save(account.work);
  await expect(
    page
      .getByRole('region', { name: 'Notifications' })
      .getByText('Saved', { exact: true }),
  ).toBeVisible();
  await page.reload();
  await expect(company).toHaveValue('Saved Studio');
  await company.fill('Discard this draft');
  await account.openForm('password');
  await account.openForm('work');
  await expect(company).toHaveValue('Saved Studio');
  await page.getByRole('link', { name: 'Posts', exact: true }).click();
  await new AppShell(page).account();
  await expect(account.profile.getByLabel('Name', { exact: true })).toHaveValue(
    'Account editor',
  );
});

test('password commands clear secrets and discard profile drafts; only the new credential logs in', async ({
  page,
}) => {
  const account = new AccountPage(page, '/account-demo');
  const auth = new AuthenticationPage(page);
  const sentinel = 'account-ui-sentinel-026';
  await account.goto();
  await expect(account.language).toHaveCount(0);
  await expect(
    page.getByRole('link', { name: 'Language', exact: true }),
  ).toHaveCount(0);
  await account.profile
    .getByLabel('Name', { exact: true })
    .fill('Unsaved profile draft');
  await account.fillPassword('incorrect', sentinel);
  const stored = () =>
    page.evaluate(() =>
      JSON.stringify({
        history: window.history.state,
        local: { ...localStorage },
        session: { ...sessionStorage },
      }),
    );
  expect(await stored()).not.toContain(sentinel);
  await account.save(account.password);
  await expect(
    account.password.getByText('The password is incorrect.', { exact: true }),
  ).toBeVisible();
  await expect(account.password.locator('input[type="password"]')).toHaveCount(
    3,
  );
  for (const input of await account.password
    .locator('input[type="password"]')
    .all())
    await expect(input).toHaveValue('');
  await account.openForm('profile');
  await expect(account.profile.getByLabel('Name', { exact: true })).toHaveValue(
    'Editor',
  );
  await account.fillPassword('password', sentinel, 'different');
  await account.save(account.password);
  await expect(
    account.password.getByText(
      'The New password field confirmation does not match.',
      { exact: true },
    ),
  ).toBeVisible();
  for (const input of await account.password
    .locator('input[type="password"]')
    .all())
    await expect(input).toHaveValue('');
  await account.fillPassword('password', sentinel);
  await account.password
    .getByLabel('Confirm password', { exact: true })
    .press('Enter');
  await expect(
    page
      .getByRole('region', { name: /^(Notifications|Notifiche)$/ })
      .getByText('Password changed', { exact: true }),
  ).toBeVisible();
  for (const input of await account.password
    .locator('input[type="password"]')
    .all())
    await expect(input).toHaveValue('');
  await account.openForm('profile');
  await expect(account.profile.getByLabel('Name', { exact: true })).toHaveValue(
    'Editor',
  );
  expect(await stored()).not.toContain(sentinel);
  await auth.signOut();
  await expect(page).toHaveURL('/login');
  await auth.signIn();
  await expect(
    page.getByText('These credentials do not match our records.', {
      exact: true,
    }),
  ).toBeVisible();
  await auth.signIn('editor@example.test', sentinel);
  await expect(page).toHaveURL('/admin/posts');
  await account.goto();
  await expect(account.profile.getByLabel('Name', { exact: true })).toHaveValue(
    'Editor',
  );
});

test('compact Account navigates between localized Forms without keeping drafts or errors', async ({
  page,
}) => {
  await page.setViewportSize({ width: 390, height: 550 });
  await page.emulateMedia({ colorScheme: 'dark' });
  const account = new AccountPage(page);
  await account.goto();
  await account.profile.getByLabel('Name', { exact: true }).fill('');
  await account.save(account.profile);
  await expect(account.profile.locator('[aria-invalid="true"]')).toHaveCount(1);
  await account.profile
    .getByLabel('Name', { exact: true })
    .fill('Still editing');
  await account.chooseLanguage('Italiano');
  await account.save(account.language);
  await expect(page.locator('html')).toHaveAttribute('lang', 'it');
  await expect(
    page
      .getByRole('region', { name: /^(Notifications|Notifiche)$/ })
      .getByText('Lingua salvata', { exact: true }),
  ).toBeVisible();
  await account.openForm('profile');
  await expect(account.profile.getByLabel('Nome', { exact: true })).toHaveValue(
    'Editor',
  );
  await expect(account.profile.locator('[aria-invalid="true"]')).toHaveCount(0);
  await expect(account.language.locator('[aria-invalid="true"]')).toHaveCount(
    0,
  );
  await account.openForm('password');
  await page.screenshot({
    path: test.info().outputPath('account-mobile-dark.png'),
    fullPage: true,
  });
  expect(
    await page.evaluate(
      () => document.documentElement.scrollWidth <= window.innerWidth,
    ),
  ).toBe(true);
  await page
    .getByRole('button', {
      name: /^(Dismiss notification|Ignora la notifica)$/,
    })
    .click();
  await account.chooseLanguage('English');
  await account.save(account.language);
  await expect(page.locator('html')).toHaveAttribute('lang', 'en');
  await expect(account.profile).toHaveCount(0);
  await expect(
    page
      .getByRole('region', { name: 'Notifications' })
      .getByText('Language saved', { exact: true }),
  ).toBeVisible();
  await page
    .getByRole('button', { name: 'Dismiss notification', exact: true })
    .click();
  // Exercise the native keyboard path as well as pointer selection above.
  const language = account.language.getByRole('combobox');
  await language.press('Enter');
  await expect(page.getByRole('listbox')).toBeVisible();
  await page.keyboard.press('ArrowDown');
  await page.keyboard.press('Enter');
  await expect(language).toContainText('Italiano');
  await account.save(account.language);
  await expect(page.locator('html')).toHaveAttribute('lang', 'it');
  await page.goto('/account-custom/posts');
  await expect(
    page.getByRole('heading', { name: 'Articoli', exact: true }),
  ).toBeVisible();
  await page.goto('/account-demo/account');
  await expect(page.locator('html')).toHaveAttribute('lang', 'en');
  await expect(account.language).toHaveCount(0);
  await expect(
    page.getByRole('link', { name: 'Language', exact: true }),
  ).toHaveCount(0);
  await expect(account.profile.getByLabel('Name', { exact: true })).toHaveValue(
    'Editor',
  );
  await page.emulateMedia({ colorScheme: 'light' });
  await account.profile
    .getByLabel('Name', { exact: true })
    .fill('Compact editor');
  await account.save(account.profile);
  await expect(
    page
      .getByRole('region', { name: /^(Notifications|Notifiche)$/ })
      .getByText('Profile saved', { exact: true }),
  ).toBeVisible();
});
