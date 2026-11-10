import { test, expect } from './fixtures';
import type { Page, Locator } from '@playwright/test';
import { AppShell } from './pages/AppShell';
import { AuthenticationPage } from './pages/AuthenticationPage';
import { ResourceIndexPage } from './pages/ResourceIndexPage';
import { ActionDialog } from './pages/ActionDialog';

test.use({ seeder: 'PlaygroundDemoSeeder', reducedMotion: 'reduce' });

async function theme(page: Page, name: string, surface?: Locator) {
  await expect(page.locator('html')).toHaveAttribute('data-astryx-theme', name);
  await expect(
    page.locator('style[data-astryx-theme], style[data-astryx-theme-prose]'),
  ).toHaveCount(0);
  if (surface) {
    await expect
      .poll(() =>
        surface.evaluate((el) =>
          getComputedStyle(el)
            .getPropertyValue('--color-text-primary')
            .trim()
            .toLowerCase(),
        ),
      )
      .toBe(name === 'neutral' ? '#111111' : '#00293c');
  }
}

test('Petrol covers guest, Index, Detail, Form, menu and Dialog; custom Account survives Panel boundaries', async ({
  page,
  detailPage,
}) => {
  await page.context().clearCookies();
  await page.emulateMedia({ colorScheme: 'light' });
  const auth = new AuthenticationPage(page);
  const shell = new AppShell(page);
  const index = new ResourceIndexPage(page, '/auth/posts');
  await auth.gotoLogin();
  await theme(page, 'laraloop-petrol');
  const authSurface = page.locator('.astryx-center');
  await expect(authSurface).toHaveCSS('background-color', 'rgb(240, 245, 247)');
  await page.emulateMedia({ colorScheme: 'dark' });
  await expect(authSurface).toHaveCSS('background-color', 'rgb(3, 12, 17)');
  await page.emulateMedia({ colorScheme: 'light' });
  await expect(auth.submit).toHaveCSS('background-color', 'rgb(0, 92, 115)');
  await auth.signIn('editor@example.test', 'incorrect');
  await expect(
    page.getByText('These credentials do not match our records.'),
  ).toBeVisible();
  await auth.signIn();
  await expect(page).toHaveURL('/auth/posts');
  await theme(page, 'laraloop-petrol', page.getByRole('heading', { level: 1 }));
  await expect(page.locator('svg.lucide-newspaper').first()).toBeVisible();
  const document = await page.evaluate(() => performance.timeOrigin);
  await index.view('Playground post 01');
  await expect(detailPage.value('Title')).toHaveText('Playground post 01');
  await theme(page, 'laraloop-petrol');
  expect(await page.evaluate(() => performance.timeOrigin)).toBe(document);
  await detailPage.edit();
  await expect(page.getByLabel('Title', { exact: true })).toHaveValue(
    'Playground post 01',
  );
  await theme(page, 'laraloop-petrol');
  await page.reload();
  await theme(page, 'laraloop-petrol');
  await index.goto();
  await shell.colorMode.click();
  await theme(page, 'laraloop-petrol', page.getByRole('menu'));
  await page.getByRole('menu').press('Escape');
  await index.action('New draft');
  const dialog = new ActionDialog(page);
  await theme(page, 'laraloop-petrol', dialog.heading);
  await dialog.title.fill('Preserved draft');
  await page.screenshot({
    path: test.info().outputPath('petrol-dialog.png'),
    animations: 'disabled',
  });
  await dialog.cancel();
  await shell.switchPanel('Authentication Playground', 'Custom account demo');
  await expect(page).toHaveURL(/\/account-custom\/account/);
  await theme(page, 'app-ocean');
  await expect(page.getByLabel('Name', { exact: true })).toBeVisible();
  expect(
    await page
      .locator('html')
      .evaluate((el) =>
        getComputedStyle(el).getPropertyValue('--radius-container').trim(),
      ),
  ).toBe('16px');
  await shell.colorMode.click();
  await theme(page, 'app-ocean', page.getByRole('menu'));
  await page.getByRole('menu').press('Escape');
  await page.reload();
  await theme(page, 'app-ocean');
  await shell.switchPanel('Custom account demo', 'Authentication Playground');
  await theme(page, 'laraloop-petrol');
  await page.goto('/admin/posts');
  await theme(page, 'neutral');
});

test('Light, Dark and System stay independent for each Panel and respond to OS changes', async ({
  page,
}) => {
  const shell = new AppShell(page);
  await page.emulateMedia({ colorScheme: 'light' });
  await shell.mode('Dark');
  await page.goto('/auth/posts');
  await theme(page, 'laraloop-petrol');
  await shell.assertMode('System');
  const heading = page.getByRole('heading', { level: 1 });
  await expect(heading).toHaveCSS('color', 'rgb(0, 41, 60)');
  await page.emulateMedia({ colorScheme: 'dark' });
  await expect(heading).toHaveCSS('color', 'rgb(220, 233, 239)');
  await shell.mode('Light');
  await expect(heading).toHaveCSS('color', 'rgb(0, 41, 60)');
  await page.reload();
  await shell.assertMode('Light');
  await page.goto('/account-custom/account');
  await theme(page, 'app-ocean');
  await shell.mode('Dark');
  await page.emulateMedia({ colorScheme: 'light' });
  await page.goto('/auth/posts');
  await shell.assertMode('Light');
  await page.goto('/admin/posts');
  await shell.assertMode('Dark');
  await theme(page, 'neutral');
  await page.goto('/account-custom/account');
  await shell.assertMode('Dark');
  await theme(page, 'app-ocean');
  await shell.mode('System');
  await expect(
    page.getByRole('heading', { name: 'Account settings', exact: true }),
  ).toHaveCSS('color', 'rgb(0, 41, 60)');
});

test('Dashboard and notification Drawer inherit Petrol, including compact BottomSheet portals', async ({
  page,
  browser,
}) => {
  await page.emulateMedia({ colorScheme: 'light' });
  await page.goto('/notifications-demo/dashboard');
  await theme(page, 'laraloop-petrol');
  await expect(page.locator('.astryx-card').first()).toBeVisible();
  await page.getByRole('button', { name: /^Notifications,/ }).click();
  const drawer = page.getByRole('dialog');
  await theme(page, 'laraloop-petrol', drawer.getByRole('heading').first());
  await expect(drawer.getByText('Playground notification 01')).toBeVisible();
  await page.screenshot({
    path: test.info().outputPath('petrol-drawer.png'),
    animations: 'disabled',
  });
  const touch = await browser.newContext({
    viewport: { width: 390, height: 844 },
    isMobile: true,
    hasTouch: true,
    colorScheme: 'dark',
    reducedMotion: 'reduce',
    storageState: await page.context().storageState(),
  });
  const mobile = await touch.newPage();
  try {
    await mobile.goto(new URL('/auth/posts', page.url()).href);
    const index = new ResourceIndexPage(mobile, '/auth/posts');
    await theme(mobile, 'laraloop-petrol');
    await index
      .row('Playground post 01')
      .getByRole('button', { name: 'More actions', exact: true })
      .click();
    const sheet = mobile.getByRole('dialog', {
      name: 'More actions',
      exact: true,
    });
    await expect(sheet).toBeVisible();
    await expect(sheet.getByRole('heading')).toHaveCSS(
      'color',
      'rgb(220, 233, 239)',
    );
    await theme(mobile, 'laraloop-petrol');
    await mobile.screenshot({
      path: test.info().outputPath('petrol-sheet-dark.png'),
      animations: 'disabled',
    });
    await sheet.press('Escape');
    await new AppShell(mobile).openNavigation();
    await expect(
      mobile.getByRole('dialog', { name: 'Navigation', exact: true }),
    ).toBeVisible();
    await theme(mobile, 'laraloop-petrol');
  } finally {
    await touch.close();
  }
});
