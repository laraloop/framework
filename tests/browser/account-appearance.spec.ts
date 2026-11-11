import { test, expect } from './fixtures';
import { AccountPage } from './pages/AccountPage';
import { AppShell } from './pages/AppShell';
import { AuthenticationPage } from './pages/AuthenticationPage';

test.use({
  seeder: 'AccountSettingsSeeder',
  colorScheme: 'light',
  reducedMotion: 'reduce',
});

test('Sage survives Back, Forward and reload; Appearance and TopNav share the local mode', async ({
  page,
  browser,
  baseURL,
}) => {
  const path = '/account-custom/account/appearance';
  const account = new AccountPage(page);
  const shell = new AppShell(page);
  await page.goto('/account-custom/account/profile');
  await account.openForm('appearance');
  const theme = account.appearance.getByRole('combobox');
  const heading = page.getByRole('heading', { name: 'Account settings' });
  const group = page.getByRole('radiogroup', { name: 'Color mode' });
  const html = page.locator('html');
  const writes: string[] = [];
  page.on('request', (request) => {
    if (!['GET', 'HEAD', 'OPTIONS'].includes(request.method())) {
      writes.push(request.method() + ' ' + request.url());
    }
  });
  await expect(theme).toContainText('Panel default');
  await expect(html).toHaveAttribute('data-astryx-theme', 'app-ocean');
  await account.chooseTheme('Sage');
  await shell.mode('Dark');
  await expect(group.getByRole('radio', { name: 'Dark' })).toBeChecked();
  await expect(theme).toContainText('Sage');
  await expect(html).toHaveAttribute('data-astryx-theme', 'app-ocean');
  expect(writes).toEqual([]);
  await account.save(account.appearance);
  await expect(html).toHaveAttribute('data-astryx-theme', 'laraloop-sage');
  await expect(heading).toHaveCSS('color', 'rgb(224, 236, 226)');
  await page.goBack();
  await expect(page).toHaveURL('/account-custom/account/profile');
  await expect(html).toHaveAttribute('data-astryx-theme', 'laraloop-sage');
  await page.goForward();
  await expect(page).toHaveURL(path);
  await expect(theme).toContainText('Sage');
  expect(writes).toEqual([]);

  await page.reload();
  await expect(html).toHaveAttribute('data-astryx-theme', 'laraloop-sage');
  await expect(theme).toContainText('Sage');
  await expect(group.getByRole('radio', { name: 'Dark' })).toBeChecked();

  const second = await browser.newContext({
    baseURL,
    colorScheme: 'light',
    viewport: { width: 390, height: 680 },
    isMobile: true,
    hasTouch: true,
  });
  try {
    const mobile = await second.newPage();
    await mobile.goto('/login');
    await new AuthenticationPage(mobile).signIn();
    await expect(mobile).toHaveURL('/admin/posts');
    await mobile.goto(path);
    await expect(mobile.locator('html')).toHaveAttribute(
      'data-astryx-theme',
      'app-ocean',
    );
    await expect(
      new AccountPage(mobile).appearance.getByRole('combobox'),
    ).toContainText('Panel default');
    await expect(mobile.getByRole('radio', { name: 'System' })).toBeChecked();
    await expect(mobile.getByRole('radio', { name: 'Light' })).toBeInViewport();
    expect(
      await mobile.evaluate(
        () => document.documentElement.scrollWidth <= innerWidth,
      ),
    ).toBe(true);
    await mobile.screenshot({
      path: test.info().outputPath('appearance-compact.png'),
    });
  } finally {
    await second.close();
  }

  await account.chooseTheme('Ocean');
  await group.getByRole('radio', { name: 'Dark' }).press('ArrowRight');
  await expect(group.getByRole('radio', { name: 'System' })).toBeChecked();
  await shell.assertMode('System');
  await expect(heading).toHaveCSS('color', 'rgb(32, 61, 42)');
  await page.emulateMedia({ colorScheme: 'dark' });
  await expect(heading).toHaveCSS('color', 'rgb(224, 236, 226)');
  await expect(theme).toContainText('Ocean');
  await shell.navigate('Posts');
  await expect(html).toHaveAttribute('data-astryx-theme', 'laraloop-sage');
  await page.goto('/admin/posts');
  await expect(html).toHaveAttribute('data-astryx-theme', 'neutral');
  await page.goto(path);
  await expect(theme).toContainText('Sage');
  await page.reload();
  await shell.assertMode('System');
  await expect(group.getByRole('radio', { name: 'System' })).toBeChecked();
  expect(writes).toEqual([]);
  const auth = new AuthenticationPage(page);
  await auth.signOut();
  await expect(page).toHaveURL('/login');
  await auth.gotoLogin();
  await expect(html).toHaveAttribute('data-astryx-theme', 'laraloop-petrol');
  await auth.signIn('reader@example.test');
  await expect(page).toHaveURL('/auth/posts');
  await page.goto(path);
  await expect(theme).toContainText('Panel default');
  await expect(html).toHaveAttribute('data-astryx-theme', 'app-ocean');
  await auth.signOut();
  await expect(page).toHaveURL('/login');
  await auth.signIn();
  await expect(page).toHaveURL('/admin/posts');
  await page.goto(path);
  await expect(theme).toContainText('Sage');
  await expect(html).toHaveAttribute('data-astryx-theme', 'laraloop-sage');

  await account.chooseTheme('Ocean');
  await account.save(account.appearance);
  await expect(html).toHaveAttribute('data-astryx-theme', 'app-ocean');
  await expect(theme).toContainText('Ocean');
  await account.chooseTheme('Panel default');
  await account.save(account.appearance);
  await page.reload();
  await expect(theme).toContainText('Panel default');
  await expect(html).toHaveAttribute('data-astryx-theme', 'app-ocean');
});

test('blocked preference storage retains theme and mode during Inertia navigation', async ({
  page,
}) => {
  await page.addInitScript(() => {
    for (const method of ['getItem', 'setItem', 'removeItem'] as const) {
      const original = Storage.prototype[method];
      Object.defineProperty(Storage.prototype, method, {
        value: function (...args: string[]) {
          if (args[0].startsWith('laraloop:'))
            throw new DOMException('Storage disabled', 'SecurityError');
          return Reflect.apply(original, this, args);
        },
      });
    }
  });
  const account = new AccountPage(page);
  await page.goto('/account-custom/account/profile');
  await account.openForm('appearance');
  await account.chooseTheme('Sage');
  await new AppShell(page).mode('Dark');
  await account.save(account.appearance);
  await page.goBack();
  await expect(page).toHaveURL('/account-custom/account/profile');
  await expect(page.locator('html')).toHaveAttribute(
    'data-astryx-theme',
    'laraloop-sage',
  );
  await expect(
    page.getByRole('heading', { name: 'Account settings' }),
  ).toHaveCSS('color', 'rgb(224, 236, 226)');
  await page.goForward();
  await expect(account.appearance.getByRole('combobox')).toContainText('Sage');
});
