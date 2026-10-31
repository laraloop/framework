import { test, expect } from './fixtures';
import { AuthenticationPage } from './pages/AuthenticationPage';
import { ResourceIndexPage } from './pages/ResourceIndexPage';

test.use({ account: null, seeder: 'AuthenticationSeeder' });

test('guest login preserves email, clears secrets and returns to intended with a new document; logout is a normal POST', async ({
  page,
}) => {
  const auth = new AuthenticationPage(page);
  await page.goto('/auth/posts/create');
  await expect(page).toHaveURL('/auth/login');
  await page.evaluate(() => {
    document.documentElement.dataset.testDocument = 'auth';
  });
  await auth.signIn('editor@example.test', 'incorrect');
  await expect(
    page.getByText('These credentials do not match our records.', {
      exact: true,
    }),
  ).toBeVisible();
  await expect(auth.email).toHaveValue('editor@example.test');
  await expect(auth.password).toHaveValue('');
  await auth.signIn();
  await expect(page).toHaveURL('/auth/posts/create');
  await expect(page.getByLabel('Title', { exact: true })).toBeVisible();
  await expect(page.locator('html')).not.toHaveAttribute('data-test-document');
  const logout = page.waitForRequest(
    (r) => r.url().endsWith('/auth/logout') && r.method() === 'POST',
  );
  await auth.signOut();
  expect((await logout).isNavigationRequest()).toBe(true);
  expect((await logout).headers()['x-inertia']).toBeUndefined();
  await expect(page).toHaveURL('/auth/login');
  await page.goto('/auth/posts');
  await expect(page).toHaveURL('/auth/login');
});

test('Italian compact dark recovery and reset use native feedback, clear passwords and allow a new login', async ({
  page,
}) => {
  await page.setViewportSize({ width: 390, height: 400 });
  await page.emulateMedia({ colorScheme: 'dark' });
  const auth = new AuthenticationPage(page, '/auth-it');
  await auth.requestReset('missing@example.test');
  await expect(
    page.getByText(
      'Se esiste un account idoneo, è stato inviato un link per reimpostare la password.',
      { exact: true },
    ),
  ).toBeVisible();
  await expect(auth.email).toHaveValue('missing@example.test');
  await auth.gotoReset();
  await expect(page.locator('html')).toHaveAttribute('lang', 'it');
  await expect(auth.email).toHaveCount(0);
  await auth.resetPassword('changed-password', 'different');
  await expect(
    page.getByText('La conferma del campo password non corrisponde.', {
      exact: true,
    }),
  ).toBeVisible();
  await expect(page.getByLabel('Nuova password', { exact: true })).toHaveValue(
    '',
  );
  await expect(
    page.getByLabel('Conferma password', { exact: true }),
  ).toHaveValue('');
  expect(
    await page.evaluate(
      () => document.documentElement.scrollWidth <= window.innerWidth,
    ),
  ).toBe(true);
  await page.screenshot({
    path: 'apps/playground/storage/app/auth-reset-mobile.png',
    fullPage: true,
  });
  await auth.resetPassword('changed-password');
  await expect(page).toHaveURL('/auth-it/login');
  await expect(
    page.getByText('La password è stata reimpostata. Ora puoi accedere.', {
      exact: true,
    }),
  ).toBeVisible();
  await auth.signIn('editor@example.test', 'changed-password');
  await expect(page).toHaveURL('/auth-it/posts');
  await expect(
    page.getByRole('heading', { name: 'Articoli', exact: true }),
  ).toBeVisible();
});

test('direct login uses home and the shared host shell logs out to Blade', async ({
  page,
}) => {
  const auth = new AuthenticationPage(page);
  await page.emulateMedia({ colorScheme: 'light' });
  await auth.gotoLogin();
  await page.screenshot({
    path: 'apps/playground/storage/app/auth-login-desktop.png',
    fullPage: true,
  });
  await auth.signIn();
  await expect(page).toHaveURL('/auth/posts');
  await page.goto('/admin/posts');
  await expect(
    page.getByRole('heading', { name: 'Posts', exact: true }),
  ).toBeVisible();
  await auth.signOut();
  await expect(page).toHaveURL('/login');
  await expect(page.locator('#app')).toHaveCount(0);
  await auth.signIn();
  await expect(page).toHaveURL('/admin/posts');
});

test('lost session crosses back to package login without replaying a Resource write', async ({
  page,
}) => {
  const auth = new AuthenticationPage(page);
  await auth.gotoLogin();
  await auth.signIn();
  await expect(page).toHaveURL('/auth/posts');
  const index = new ResourceIndexPage(page, '/auth/posts');
  let writes = 0;
  page.on('request', (request) => {
    if (request.method() === 'POST' && request.url().includes('/auth/posts'))
      writes++;
  });
  await page.context().clearCookies();
  await index.create();
  await expect(page).toHaveURL('/auth/login');
  await expect(page.locator('iframe')).toHaveCount(0);
  await auth.signIn();
  await expect(page).toHaveURL('/auth/posts/create');
  await expect(page.getByLabel('Title', { exact: true })).toHaveValue('');
  expect(writes).toBe(0);
});
