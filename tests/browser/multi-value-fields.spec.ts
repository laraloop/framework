import { test, expect } from './fixtures';
import { ResourceIndexPage } from './pages/ResourceIndexPage';
import { TableViewOptions } from './pages/TableViewOptions';
import { ResourcePanel } from './pages/ResourcePanel';
import { AppShell } from './pages/AppShell';

const path = '/admin/primitive-posts';

test('multiple choices persist ordered strings, reopen and clear in Create/Edit and Detail', async ({
  page,
  formPage,
  detailPage,
}) => {
  await page.goto(`${path}/create`);
  await formPage.title.fill('Multi-value journey');
  await formPage.number('Quantity').fill('0');
  await formPage.toggleMultiple('Channels', ['Other', 'Email']);
  await formPage.setChoice('Audiences', 'Partners', true);
  await formPage.setChoice('Audiences', 'Readers', true);
  const submitted = page.waitForRequest(
    (r) => r.method() === 'POST' && new URL(r.url()).pathname === path,
  );
  await formPage.save();
  const data = (await submitted).postDataJSON();
  expect(data.channels).toEqual(['0', 'email']);
  expect(data.audiences).toEqual(['partners', 'readers']);
  await expect(page).toHaveURL(/primitive-posts\/\d+\/edit$/);
  const edit = page.url();
  await page.reload();
  await expect(formPage.multiple('Channels')).toContainText('2 selected');
  await expect(
    formPage
      .choices('Audiences')
      .getByRole('checkbox', { name: 'Partners', exact: true }),
  ).toBeChecked();
  await page.goto(edit.replace(/\/edit$/, ''));
  await expect(
    detailPage.value('Channels').locator('.astryx-badge:visible'),
  ).toHaveText(['Other', 'Email']);
  await expect(
    detailPage.value('Audiences').locator('.astryx-badge'),
  ).toHaveText(['Partners', 'Readers']);
  await page.goto(edit);
  await formPage.toggleMultiple('Channels', ['Other', 'Email']);
  await formPage.setChoice('Audiences', 'Partners', false);
  await formPage.setChoice('Audiences', 'Readers', false);
  const cleared = page.waitForResponse((r) => r.request().method() === 'PATCH');
  await formPage.save();
  await cleared;
  await page.reload();
  await expect(formPage.multiple('Channels')).not.toContainText('selected');
  await expect(
    formPage.choices('Audiences').getByRole('checkbox', { checked: true }),
  ).toHaveCount(0);
  const payload = await (
    await page.request.get(edit, { headers: { Accept: 'application/json' } })
  ).json();
  expect(payload.form.values.channels).toEqual([]);
  expect(payload.form.values.audiences).toEqual([]);
  await page.goto(edit.replace(/\/edit$/, ''));
  await expect(detailPage.value('Channels')).toHaveText('—');
  await expect(detailPage.value('Audiences')).toHaveText('—');
});

test('list errors preserve choices and focus the control or group before correction', async ({
  page,
  formPage,
}) => {
  await page.goto(`${path}/1/edit`);
  await formPage.toggleMultiple('Channels', ['Audio']);
  await formPage.setChoice('Audiences', 'Staff', true);
  await formPage.save();
  await expect(
    page.getByText('The Channels field must not have more than 5 items.', {
      exact: true,
    }),
  ).toBeVisible();
  await expect(formPage.multiple('Channels')).toBeFocused();
  await expect(formPage.multiple('Channels')).toContainText('6 selected');
  await formPage.toggleMultiple('Channels', ['Audio']);
  await formPage.save();
  await expect(
    page.getByText('The Audiences field must not have more than 3 items.', {
      exact: true,
    }),
  ).toBeVisible();
  await expect(formPage.choices('Audiences')).toBeFocused();
  await expect(
    formPage.choices('Audiences').getByRole('checkbox', { checked: true }),
  ).toHaveCount(4);
  await formPage.setChoice('Audiences', 'Staff', false);
  const saved = page.waitForResponse((r) => r.request().method() === 'PATCH');
  await formPage.save();
  await saved;
  await page.reload();
  await expect(formPage.multiple('Channels')).toContainText('5 selected');
  await expect(
    formPage.choices('Audiences').getByRole('checkbox', { checked: true }),
  ).toHaveCount(3);
});

test('badge overflow is keyboard accessible without selecting or opening the row; widths survive view options', async ({
  page,
}) => {
  await page.setViewportSize({ width: 1100, height: 850 });
  const index = new ResourceIndexPage(page, path);
  await index.goto();
  const row = index.row('Foundation post 01');
  const trigger = row.getByRole('button', {
    name: 'Show 3 more items',
    exact: true,
  });
  await expect(trigger).toBeVisible();
  const channels = row.locator('td').nth(4);
  const audienceBadges = row.locator('td').nth(5).locator('.astryx-badge');
  await expect(audienceBadges).toHaveText(['Readers', 'Members', 'Partners']);
  expect((await audienceBadges.last().boundingBox())!.y).toBeGreaterThan(
    (await audienceBadges.first().boundingBox())!.y,
  );
  expect((await channels.boundingBox())!.width).toBeCloseTo(240, 0);
  expect(
    (await row.locator('td').nth(1).boundingBox())!.width,
  ).toBeGreaterThanOrEqual(179);
  // The native layout shares flexible space; a minimum is not the resulting width.
  expect(
    (await row.locator('td').nth(2).boundingBox())!.width,
  ).toBeGreaterThanOrEqual(59);
  expect((await row.locator('td').nth(2).boundingBox())!.width).toBeCloseTo(
    (await row.locator('td').nth(3).boundingBox())!.width,
    0,
  );
  const panel = page.getByRole('region', { name: 'Record panel', exact: true });
  await expect(panel).toHaveCount(0);
  await trigger.press('Enter');
  await expect(panel).toHaveCount(0);
  const popover = page.getByRole('dialog', {
    name: 'Show 3 more items',
    exact: true,
  });
  await expect(popover.locator('.astryx-badge')).toHaveText([
    'Social',
    'Print',
    'Other',
  ]);
  await popover.getByText('Social', { exact: true }).click();
  await expect(panel).toHaveCount(0);
  await expect(row.getByRole('checkbox')).not.toBeChecked();
  await expect(page).toHaveURL(path);
  await popover.press('Escape');
  await expect(popover).toBeHidden();
  await expect(trigger).toBeFocused();
  await index.select('Foundation post 01');
  await trigger.click();
  await expect(panel).toHaveCount(0);
  await popover.getByText('Social', { exact: true }).click();
  await expect(panel).toHaveCount(0);
  await expect(page).toHaveURL(path);
  await expect(row.getByRole('checkbox')).toBeChecked();
  await popover.press('Escape');
  await expect(trigger).toBeFocused();
  await index.clearSelection();
  await row
    .getByRole('cell', { name: 'Foundation post 01', exact: true })
    .click();
  await expect(panel).toBeVisible();
  await panel.getByRole('button', { name: 'Cancel', exact: true }).click();
  await expect(panel).toHaveCount(0);
  const view = new TableViewOptions(page);
  await view.open();
  await view.visible('Rating', false);
  await view.move('Channels', 'up');
  await view.sticky('Start', true);
  await view.sticky('End', true);
  await view.close();
  await expect(
    page.getByRole('columnheader').filter({ hasText: 'Rating' }),
  ).toHaveCount(0);
  expect(
    (await (await index.column('Channels')).first().boundingBox())!.width,
  ).toBeCloseTo(240, 0);
  const scroller = page.getByRole('group', { name: 'Table', exact: true });
  const left = (await row.locator('td').nth(1).boundingBox())!.x;
  await scroller.evaluate((el) => {
    el.scrollLeft = el.scrollWidth;
  });
  // Fixed and minimum demo widths force horizontal scrolling in this viewport.
  await expect
    .poll(() => scroller.evaluate((el) => el.scrollLeft))
    .toBeGreaterThan(0);
  expect((await row.locator('td').nth(1).boundingBox())!.x).toBeCloseTo(
    left,
    0,
  );
});

test('panel detects dirty array changes and saves through the shared Form', async ({
  page,
  formPage,
}) => {
  const index = new ResourceIndexPage(page, path);
  const panel = new ResourcePanel(page);
  await index.goto();
  await index.action('Edit in panel', 'Foundation post 03');
  await formPage.toggleMultiple('Channels', ['Other', 'Web']);
  await formPage.setChoice('Audiences', 'Members', true);
  await panel.close();
  await expect(page.getByRole('alertdialog')).toBeVisible();
  await panel.continueEditing();
  await expect(formPage.multiple('Channels')).toContainText('2 selected');
  const submitted = page.waitForRequest((r) => r.method() === 'PATCH');
  await panel.saveButton.click();
  expect((await submitted).postDataJSON().channels).toEqual(['0', 'web']);
  await expect(panel.root).toBeHidden();
  await index.action('Edit in panel', 'Foundation post 03');
  await expect(formPage.multiple('Channels')).toContainText('2 selected');
  await expect(
    formPage
      .choices('Audiences')
      .getByRole('checkbox', { name: 'Members', exact: true }),
  ).toBeChecked();
  await panel.close();
  await expect(page.getByRole('alertdialog')).toBeHidden();
  await expect(panel.root).toBeHidden();
});

test.describe('compact touch', () => {
  test.use({
    viewport: { width: 390, height: 844 },
    hasTouch: true,
    isMobile: true,
  });
  test('Detail wrap and overflow remain readable and closable in both themes', async ({
    page,
    detailPage,
  }) => {
    await page.goto(`${path}/1`);
    const shell = new AppShell(page);
    for (const mode of ['Light', 'Dark'] as const) {
      await shell.mode(mode);
      const trigger = detailPage
        .value('Channels')
        .getByRole('button', { name: 'Show 3 more items', exact: true });
      await trigger.tap();
      const popover = page.getByRole('dialog', {
        name: 'Show 3 more items',
        exact: true,
      });
      await expect(popover.locator('.astryx-badge')).toHaveText([
        'Social',
        'Print',
        'Other',
      ]);
      await page
        .getByRole('heading', { name: 'Primitive posts · #1', exact: true })
        .tap();
      await expect(popover).toBeHidden();
      await expect(
        detailPage.value('Audiences').locator('.astryx-badge'),
      ).toHaveText(['Readers', 'Members', 'Partners']);
      expect(
        await page.evaluate(
          () => document.documentElement.scrollWidth <= innerWidth,
        ),
      ).toBe(true);
    }
  });
});
