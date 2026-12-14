import { test, expect } from './fixtures';
import { ResourceIndexPage } from './pages/ResourceIndexPage';
import { ResourcePanel } from './pages/ResourcePanel';
import { AppShell } from './pages/AppShell';

const path = '/admin/presentation-posts';

test('closed Tokenizer searches labels locally, persists codes, removes and clears', async ({
  page,
  formPage,
}) => {
  await page.goto(`${path}/create`);
  await formPage.title.fill('Tokenizer journey');
  const searches: string[] = [];
  page.on('request', (request) => {
    if (['fetch', 'xhr'].includes(request.resourceType()))
      searches.push(request.url());
  });
  await formPage.addToken('Channels', 'Other');
  await formPage.addToken('Channels', 'Email');
  await formPage.addToken('Channels', 'Web');
  await formPage.removeToken('Channels', 'Web');
  expect(searches).toEqual([]);
  await formPage.save();
  await expect(page).toHaveURL(/presentation-posts\/\d+\/edit$/);
  const edit = page.url();
  await page.reload();
  await expect(
    formPage
      .tokenizer('Channels')
      .getByRole('button', { name: 'Remove Other', exact: true }),
  ).toBeVisible();
  const payload = await (
    await page.request.get(edit, { headers: { Accept: 'application/json' } })
  ).json();
  expect(payload.form.values.channels).toEqual(['0', 'email']);
  await formPage.removeToken('Channels', 'Other');
  await formPage.removeToken('Channels', 'Email');
  const saved = page.waitForResponse((r) => r.request().method() === 'PATCH');
  await formPage.save();
  await saved;
  await page.reload();
  const cleared = await (
    await page.request.get(edit, { headers: { Accept: 'application/json' } })
  ).json();
  expect(cleared.form.values.channels).toEqual([]);
  await expect(
    formPage.tokenizer('Channels').getByRole('button', { name: /^Remove / }),
  ).toHaveCount(0);
});

test('free Tokenizer keeps values after validation in the shared Form Dialog', async ({
  page,
  formPage,
  dialogForm,
}) => {
  const index = new ResourceIndexPage(page, path);
  await index.goto();
  await index.action('Create in dialog');
  await expect(dialogForm.root).toBeVisible();
  await formPage.addToken('Keywords', 'New phrase', 'Create "New phrase"');
  await dialogForm.save();
  await expect(
    dialogForm.root
      .locator('.astryx-field-status')
      .filter({ hasText: 'The Title field is required.' }),
  ).toBeVisible();
  await expect(
    formPage
      .tokenizer('Keywords')
      .getByRole('button', { name: 'Remove New phrase', exact: true }),
  ).toBeVisible();
  await dialogForm.fill('Title', 'Free Tokenizer journey');
  await dialogForm.save();
  await expect(dialogForm.root).toBeHidden();
  await index.simpleSearch.fill('Free Tokenizer journey');
  await index.simpleSearch.press('Enter');
  await expect(index.row('Free Tokenizer journey')).toBeVisible();
  await index.action('Edit in dialog', 'Free Tokenizer journey');
  await expect(
    formPage
      .tokenizer('Keywords')
      .getByRole('button', { name: 'Remove New phrase', exact: true }),
  ).toBeVisible();
  await dialogForm.cancel();
});

test('Badge and Link retain literal text and native mouse, keyboard and new tab navigation', async ({
  page,
  formPage,
  detailPage,
}) => {
  await page.goto(`${path}/1/edit`);
  await formPage.title.fill('<b>Literal title</b>');
  const saved = page.waitForResponse((r) => r.request().method() === 'PATCH');
  await formPage.save();
  await saved;
  const index = new ResourceIndexPage(page, path);
  await index.goto();
  const row = index.row('<b>Literal title</b>');
  const link = row.getByRole('link', {
    name: '<b>Literal title</b>',
    exact: true,
  });
  await expect(link.locator('b')).toHaveCount(0);
  await expect(row.locator('.astryx-badge').first()).toHaveText('Draft');
  await expect(row.getByRole('checkbox')).not.toBeChecked();
  await link.click();
  await expect(page).toHaveURL('/admin/posts/1');
  await index.goto();
  await link.focus();
  await link.press('Enter');
  await expect(page).toHaveURL('/admin/posts/1');
  await index.goto();
  await expect(row.getByRole('checkbox')).not.toBeChecked();
  await expect(new ResourcePanel(page).root).toBeHidden();
  await page.goto(`${path}/1`);
  const external = detailPage.value('Title').getByRole('link');
  await expect(external).toHaveAttribute('target', '_blank');
  await expect(external).toHaveAttribute('rel', /noopener/);
  const popup = page.waitForEvent('popup');
  await external.click();
  const opened = await popup;
  await expect(opened).toHaveURL('/admin/posts/1');
  await opened.close();
});

test('images load locally with independent width, native ratio and null placeholder in the Detail panel', async ({
  page,
}) => {
  await page.setViewportSize({ width: 1440, height: 950 });
  const index = new ResourceIndexPage(page, path);
  await index.goto();
  const first = index.row('Foundation post 01');
  await expect(first.locator('td').nth(3)).toHaveText('—');
  await expect(first.getByRole('img')).toHaveCount(0);
  const second = index.row('Foundation post 02');
  const image = second.getByRole('img', {
    name: 'Blue and gold landscape illustration',
    exact: true,
  });
  await expect(image).toBeVisible();
  expect(
    await image.evaluate(
      (img: HTMLImageElement) => img.complete && img.naturalWidth > 0,
    ),
  ).toBe(true);
  const box = (await image.boundingBox())!;
  expect(box.width).toBeCloseTo(80, 0);
  expect(box.width / box.height).toBeCloseTo(2, 1);
  expect((await second.locator('td').nth(3).boundingBox())!.width).toBeCloseTo(
    140,
    0,
  );
  await index.action('View in panel', 'Foundation post 02');
  const panel = new ResourcePanel(page);
  await expect(panel.root).toBeVisible();
  const detailImage = panel.root.getByRole('img', {
    name: 'Blue and gold landscape illustration',
    exact: true,
  });
  await expect(detailImage).toBeVisible();
  expect((await detailImage.boundingBox())!.width).toBeCloseTo(160, 0);
  await panel.close();
});

test('Timestamp uses native auto, absolute, hover and live formats with a controlled clock and no polling', async ({
  page,
  detailPage,
}) => {
  const payload = await (
    await page.request.get(`${path}/1`, {
      headers: { Accept: 'application/json' },
    })
  ).json();
  const timestamp = payload.detail.schema.find(
    (entry: { key: string }) => entry.key === 'created_at',
  ).content.datetime;
  await page.clock.install({ time: new Date(Date.parse(timestamp) + 30_000) });
  await page.goto(`${path}/1`);
  const recent = detailPage.value('Created on').locator('time');
  await expect(recent).toHaveText(/seconds? ago/);
  const absolute = await detailPage.value('Updated on').innerText();
  await expect(detailPage.value('Published at')).toContainText(
    '4 November 2026, 00:07:45',
  );
  // The native hover card attaches its listeners after its module loads.
  await page.waitForLoadState('networkidle');
  await recent.hover();
  await expect(
    page.getByRole('dialog', { name: 'Timestamp details', exact: true }),
  ).toBeVisible();
  await page.getByRole('heading', { level: 1 }).hover();
  const requests: string[] = [];
  page.on('request', (request) => {
    if (['fetch', 'xhr'].includes(request.resourceType()))
      requests.push(request.url());
  });
  await page.clock.fastForward(90_000);
  await expect(recent).toHaveText(/minutes? ago/);
  expect(requests).toEqual([]);
  await expect(detailPage.value('Updated on')).toHaveText(absolute);
  await page.clock.fastForward(8 * 86400_000);
  // Re-render from navigation so auto selects its absolute representation beyond the threshold.
  await page.reload();
  await expect(recent).not.toHaveText(/ago|yesterday/);
});

test.describe('touch', () => {
  test.use({
    viewport: { width: 390, height: 844 },
    isMobile: true,
    hasTouch: true,
  });
  test('native Tokenizer remains usable in Light and Dark without page overflow', async ({
    page,
    formPage,
  }) => {
    await page.goto(`${path}/create`);
    const shell = new AppShell(page);
    await shell.mode('Light');
    await expect(shell.colorMode).toBeFocused();
    const warnings: string[] = [];
    page.on('console', (message) => {
      if (message.type() === 'warning') warnings.push(message.text());
    });
    await formPage.addToken('Channels', 'Email');
    await formPage.openTokenSheet('Channels');
    await formPage.searchTokenSheet('Channels', 'Web');
    await formPage
      .tokenSheet('Channels')
      .getByRole('checkbox', { name: 'Web', exact: true })
      .check();
    await formPage.discardTokenSheet('Channels');
    await expect(formPage.tokenizer('Channels')).not.toContainText('Web');
    await formPage.removeToken('Channels', 'Email');
    await expect(formPage.tokenizer('Channels')).not.toContainText('Email');
    await formPage.addToken('Channels', 'Email');
    await shell.mode('Dark');
    await expect(shell.colorMode).toBeFocused();
    await formPage.addToken('Keywords', 'Touch token', 'Create "Touch token"');
    await expect(formPage.tokenizer('Keywords')).toContainText('Touch token');
    expect(
      await page.evaluate(
        () => document.documentElement.scrollWidth <= innerWidth,
      ),
    ).toBe(true);
    await formPage.title.fill('Touch Tokenizer');
    await expect(formPage.title).toHaveValue('Touch Tokenizer');
    await formPage.save();
    await expect(page).toHaveURL(/presentation-posts\/\d+\/edit$/);
    await page.reload();
    await expect(formPage.tokenizer('Channels')).toContainText('Email');
    await expect(formPage.tokenizer('Keywords')).toContainText('Touch token');
    expect(warnings).toEqual([]);
  });
});
