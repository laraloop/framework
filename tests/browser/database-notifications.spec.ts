import { test, expect } from './fixtures';
import { NotificationsDrawer } from './pages/NotificationsDrawer';
import { AppShell } from './pages/AppShell';
import { ResourceIndexPage } from './pages/ResourceIndexPage';

// Keep Chromium's BFCache enabled so Back exercises restoration, not a fresh mount.
test.use({
  seeder: 'DatabaseNotificationsSeeder',
  channel: 'chromium',
  launchOptions: { ignoreDefaultArgs: ['--disable-back-forward-cache'] },
});
const base = '/notifications-demo/notifications';

test('real pages, filters and commands persist; native Drawer keeps header fixed and reloads the first portion', async ({
  page,
}) => {
  await page.goto('/notifications-demo/dashboard');
  const drawer = new NotificationsDrawer(page);
  await expect(drawer.trigger).toHaveAccessibleName('Notifications, 23 unread');
  await drawer.open();
  await expect(drawer.actions).toHaveCount(20);
  await expect(
    drawer.surface.getByText('Host-only notification', { exact: true }),
  ).toHaveCount(0);
  const heading = drawer.surface.getByRole('heading', {
    name: 'Notifications',
    exact: true,
  });
  const start = await heading.boundingBox();
  await drawer.more();
  await expect(drawer.actions).toHaveCount(30);
  expect((await heading.boundingBox())?.y).toBe(start?.y);
  await drawer.command('Notification 29', 'Mark as read');
  await expect(drawer.actions).toHaveCount(20);
  await expect(drawer.trigger).toHaveAccessibleName('Notifications, 22 unread');
  await drawer.command('Your post is published', 'Mark as read');
  await expect(page).toHaveURL('/notifications-demo/dashboard');
  await expect(drawer.trigger).toHaveAccessibleName('Notifications, 21 unread');
  await drawer.command('Your post is published', 'Mark as unread');
  await expect(drawer.trigger).toHaveAccessibleName('Notifications, 22 unread');
  await drawer.command('Notification 01', 'Dismiss');
  await expect(
    drawer.surface.getByText('Notification 01', { exact: true }),
  ).toHaveCount(0);
  await drawer.filter('Unread');
  await expect(drawer.list).toHaveAccessibleName('Unread notifications');
  await expect(drawer.actions).toHaveCount(20);
  await drawer.more();
  await expect(drawer.actions).toHaveCount(21);
  await drawer.readAll();
  await expect(
    drawer.surface.getByText('You’re all caught up', { exact: true }),
  ).toBeVisible();
  await drawer.close();
  await page.reload();
  await expect(drawer.trigger).toHaveAccessibleName('Notifications, 0 unread');
  await drawer.open();
  await expect(drawer.actions).toHaveCount(20);
  await drawer.more();
  await expect(drawer.actions).toHaveCount(29);
  expect((await (await page.request.get(base)).json()).unreadCount).toBe(0);
});

test.describe('document history', () => {
  test('Back restores a usable Drawer and count polling after following an unread notification', async ({
    page,
  }) => {
    test.setTimeout(60_000);
    await page.goto('/notifications-demo/posts/create');
    const drawer = new NotificationsDrawer(page);
    await expect(drawer.trigger).toHaveAccessibleName(
      'Notifications, 23 unread',
    );
    await page.getByLabel('Title', { exact: true }).fill('Draft kept on Back');
    const documentOrigin = await page.evaluate(() => performance.timeOrigin);
    await drawer.open();
    await expect(drawer.actions).toHaveCount(20);
    await drawer.follow('Your post is published');
    await expect(page).toHaveURL(/\/notifications-demo\/posts\/\d+$/);
    expect(await page.evaluate(() => performance.timeOrigin)).not.toBe(
      documentOrigin,
    );
    // Wait for the destination's own count before observing the restored document.
    await expect(drawer.trigger).toHaveAccessibleName(
      'Notifications, 22 unread',
    );
    let resumedCounts = 0;
    page.on('response', (response) => {
      if (response.url().endsWith(`${base}/unread-count`) && response.ok())
        resumedCounts++;
    });
    await page.goBack({ waitUntil: 'commit' });
    await expect(page).toHaveURL('/notifications-demo/posts/create');
    // Require restoration of the same document, not a fresh mount from an HTTP cache.
    expect(await page.evaluate(() => performance.timeOrigin)).toBe(
      documentOrigin,
    );
    await expect(page.getByLabel('Title', { exact: true })).toHaveValue(
      'Draft kept on Back',
    );
    await expect
      .poll(() => resumedCounts, { timeout: 35_000 })
      .toBeGreaterThan(0);
    await expect(drawer.trigger).toHaveAccessibleName(
      'Notifications, 22 unread',
    );
    await drawer.open();
    await expect(drawer.actions).toHaveCount(20);
    await expect(
      drawer.surface.getByRole('button', {
        name: 'Mark all as read',
        exact: true,
      }),
    ).toBeEnabled();
    await drawer.filter('Unread');
    await expect(drawer.list).toHaveAccessibleName('Unread notifications');
    await drawer.more();
    await expect(drawer.actions).toHaveCount(22);
    await drawer.command('Notification 01', 'Mark as read');
    await expect(drawer.trigger).toHaveAccessibleName(
      'Notifications, 21 unread',
    );
    await expect(drawer.actions).toHaveCount(20);
  });
});

test.describe('compact touch', () => {
  test.use({ hasTouch: true, isMobile: true });
  test('mobile light and dark, theme and account menus, followed link marks read before document navigation', async ({
    page,
  }, testInfo) => {
    await page.setViewportSize({ width: 390, height: 740 });
    await page.goto('/notifications-demo/posts/create');
    const shell = new AppShell(page);
    const drawer = new NotificationsDrawer(page);
    await shell.mode('Light');
    await shell.assertMode('Light');
    await drawer.open();
    await expect(drawer.actions).toHaveCount(20);
    expect((await drawer.surface.boundingBox())?.width).toBeLessThanOrEqual(
      390,
    );
    await expect
      .poll(async () => Math.round((await drawer.surface.boundingBox())!.x))
      .toBe(56);
    await page.screenshot({
      path: testInfo.outputPath('notifications-mobile-light.png'),
    });
    await drawer.surface
      .getByRole('button', { name: 'Close notifications' })
      .press('Escape');
    await expect(drawer.surface).not.toBeVisible();
    await expect(drawer.trigger).toBeFocused();
    await shell.mode('Dark');
    await drawer.open();
    await expect(drawer.actions).toHaveCount(20);
    await expect
      .poll(async () => Math.round((await drawer.surface.boundingBox())!.x))
      .toBe(56);
    await page.screenshot({
      path: testInfo.outputPath('notifications-mobile-dark.png'),
    });
    const before = await page.evaluate(() => performance.timeOrigin);
    await drawer.follow('Your post is published');
    await expect(page).toHaveURL(/\/notifications-demo\/posts\/\d+$/);
    expect(await page.evaluate(() => performance.timeOrigin)).not.toBe(before);
    expect(
      (await (await page.request.get(base)).json()).items[0].readAt,
    ).not.toBeNull();
    await shell.account();
    await expect(page).toHaveURL('/notifications-demo/account/profile');
    await shell.assertMode('Dark');
    await shell.signOut();
    await expect(page).toHaveURL('/notifications-demo/login');
    await page.getByLabel('Email', { exact: true }).fill('reader@example.test');
    await page.getByLabel('Password', { exact: true }).fill('password');
    await page.getByRole('button', { name: 'Sign in', exact: true }).click();
    await drawer.open();
    await expect(drawer.actions).toHaveCount(1);
    await expect(
      drawer.surface.getByText('Reader notification', { exact: true }),
    ).toBeVisible();
    await drawer.command('Reader notification', 'Dismiss');
    await expect(
      drawer.surface.getByText('No notifications', { exact: true }),
    ).toBeVisible();
  });
});

test('local polling waits for completion, pauses hidden, preserves form and cleans up after leaving the Panel', async ({
  page,
}) => {
  await page.clock.install();
  const calls: string[] = [];
  page.on('request', (request) => {
    if (request.resourceType() === 'fetch' || request.resourceType() === 'xhr')
      calls.push(request.url());
  });
  await page.goto('/notifications-demo/posts/create');
  const drawer = new NotificationsDrawer(page);
  await expect(drawer.trigger).toHaveAccessibleName('Notifications, 23 unread');
  // Internal Inertia visits keep this shell, including its initial count and timer.
  const documentOrigin = await page.evaluate(() => performance.timeOrigin);
  const index = new ResourceIndexPage(page, '/notifications-demo/posts');
  await index.navigate('Posts');
  await expect(page).toHaveURL('/notifications-demo/posts');
  await index.create();
  await expect(page).toHaveURL('/notifications-demo/posts/create');
  expect(await page.evaluate(() => performance.timeOrigin)).toBe(
    documentOrigin,
  );
  expect(
    calls.filter((url) => url.endsWith(`${base}/unread-count`)),
  ).toHaveLength(1);
  await page
    .getByLabel('Title', { exact: true })
    .fill('Unsaved notification draft');
  const initial = calls.length;
  let release: (() => void) | undefined;
  let countRequests = 0;
  await page.route(`${base}/unread-count`, async (route) => {
    countRequests++;
    await new Promise<void>((resolve) => {
      release = resolve;
    });
    await route.continue();
  });
  await page.clock.runFor(30_100);
  await expect.poll(() => countRequests).toBe(1);
  await page.clock.runFor(90_000);
  expect(countRequests).toBe(1);
  release?.();
  await expect.poll(() => calls.length).toBe(initial + 1);
  await page.unroute(`${base}/unread-count`);
  await expect(page.getByLabel('Title', { exact: true })).toHaveValue(
    'Unsaved notification draft',
  );
  // A controlled visibility event covers the browser-headless limitation.
  await page.evaluate(() => {
    Object.defineProperty(document, 'visibilityState', {
      configurable: true,
      value: 'hidden',
    });
    document.dispatchEvent(new Event('visibilitychange'));
  });
  const hidden = calls.length;
  await page.clock.runFor(90_000);
  expect(calls.length).toBe(hidden);
  await page.evaluate(() => {
    Object.defineProperty(document, 'visibilityState', {
      configurable: true,
      value: 'visible',
    });
    document.dispatchEvent(new Event('visibilitychange'));
  });
  await expect.poll(() => calls.length).toBe(hidden + 1);
  expect(
    calls
      .slice(initial)
      .every((url) => url.endsWith('/notifications/unread-count')),
  ).toBe(true);
  await drawer.open();
  await expect(drawer.actions).toHaveCount(20);
  await drawer.close();
  await expect(page.getByLabel('Title', { exact: true })).toHaveValue(
    'Unsaved notification draft',
  );
  await new AppShell(page).signOut();
  await expect(page).toHaveURL('/notifications-demo/login');
  const ended = calls.length;
  await page.clock.runFor(90_000);
  expect(calls.length).toBe(ended);
});

test('replacement reads and failures preserve count and command truth without optimistic writes or retries', async ({
  page,
}) => {
  await page.goto('/notifications-demo/posts/create');
  const drawer = new NotificationsDrawer(page);
  await expect(drawer.trigger).toHaveAccessibleName('Notifications, 23 unread');
  let release: (() => void) | undefined;
  await page.route(`${base}?filter=all`, async (route) => {
    await new Promise<void>((resolve) => {
      release = resolve;
    });
    await route
      .fulfill({ json: { items: [], unreadCount: 999, nextCursor: null } })
      .catch((error) => {
        // Chromium has already handled the aborted request when the replacement wins.
        if (!String(error).includes('Route is already handled')) throw error;
      });
  });
  await drawer.open();
  await expect.poll(() => typeof release).toBe('function');
  await drawer.filter('Unread');
  await expect(drawer.actions).toHaveCount(20);
  release?.();
  await page.unroute(`${base}?filter=all`);
  await expect(drawer.trigger).toHaveAccessibleName('Notifications, 23 unread');
  let writes = 0;
  await page.route(`${base}/*`, async (route) => {
    if (route.request().method() === 'PATCH') {
      writes++;
      await route.fulfill({ status: 500, json: { message: 'test error' } });
    } else await route.continue();
  });
  await drawer.command('Your post is published', 'Mark as read');
  await expect(
    drawer.surface.getByText(
      'Unable to update the notification. Please try again.',
    ),
  ).toBeVisible();
  await expect(drawer.trigger).toHaveAccessibleName('Notifications, 23 unread');
  expect(writes).toBe(1);
  await page.unroute(`${base}/*`);
  await drawer.close();
  await page.route(`${base}?*`, (route) =>
    route.fulfill({ status: 403, json: { message: 'denied' } }),
  );
  await drawer.open();
  await expect(
    drawer.surface.getByText('You do not have access to these notifications.'),
  ).toBeVisible();
  await expect(
    drawer.surface.getByText('No notifications', { exact: true }),
  ).toHaveCount(0);
  await expect(drawer.trigger).toHaveAccessibleName('Notifications, 23 unread');
  await page.unroute(`${base}?*`);
  await drawer.close();
  await drawer.open();
  await expect(drawer.actions).toHaveCount(20);
});

test('unknown count stays unknown on failure; authorization stops polling and closing does not cancel an acknowledged write', async ({
  page,
}) => {
  await page.clock.install();
  let counts = 0;
  let status = 500;
  await page.route(`${base}/unread-count`, (route) => {
    counts++;
    return route.fulfill({ status, json: { message: 'test failure' } });
  });
  await page.goto('/notifications-demo/posts/create');
  const drawer = new NotificationsDrawer(page);
  await expect.poll(() => counts).toBe(1);
  await expect(drawer.trigger).toHaveAccessibleName('Notifications');
  await drawer.open();
  await expect(drawer.actions).toHaveCount(20);
  await expect(drawer.trigger).toHaveAccessibleName('Notifications, 23 unread');
  await drawer.close();
  status = 401;
  await page.clock.runFor(30_100);
  await expect.poll(() => counts).toBe(2);
  await page.clock.runFor(90_000);
  expect(counts).toBe(2);
  await expect(drawer.trigger).toHaveAccessibleName('Notifications, 23 unread');
  await drawer.open();
  await expect(drawer.actions).toHaveCount(20);
  await page.unroute(`${base}/unread-count`);
  let release: (() => void) | undefined;
  let writes = 0;
  await page.route(`${base}/*`, async (route) => {
    if (route.request().method() !== 'PATCH') return route.continue();
    writes++;
    await new Promise<void>((resolve) => {
      release = resolve;
    });
    await route.continue();
  });
  await drawer.command('Your post is published', 'Mark as read');
  await expect.poll(() => typeof release).toBe('function');
  await drawer.close();
  await page.route(`${base}?filter=all`, (route) =>
    route.fulfill({ status: 500, json: { message: 'refresh failure' } }),
  );
  const refreshed = page.waitForResponse(
    (response) =>
      response.url().endsWith('?filter=all') && response.status() === 500,
  );
  release?.();
  await refreshed;
  expect(writes).toBe(1);
  expect(
    (await (await page.request.get(base)).json()).items[0].readAt,
  ).not.toBeNull();
  await page.unroute(`${base}?filter=all`);
  await page.unroute(`${base}/*`);
  await drawer.open();
  await expect(drawer.actions).toHaveCount(20);
  await expect(drawer.trigger).toHaveAccessibleName('Notifications, 22 unread');
  expect(writes).toBe(1);
});
