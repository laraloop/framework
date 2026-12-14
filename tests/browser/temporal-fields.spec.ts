import { test, expect, trackSubmissions } from './fixtures';
import { ResourceIndexPage } from './pages/ResourceIndexPage';
import { AppShell } from './pages/AppShell';

const path = '/admin/primitive-posts';

test('temporal CRUD reopens local values and reads semantic time; hidden seconds survive an unchanged save', async ({
  page,
  formPage,
  detailPage,
}) => {
  await page.goto(`${path}/1/edit`);
  await expect(formPage.temporalTime('Opening time')).toHaveValue('10:07');
  const unchanged = page.waitForRequest((r) => r.method() === 'PATCH');
  await formPage.save();
  expect((await unchanged).postDataJSON().opens_at).toBe('10:07:45');
  await expect(
    page
      .getByRole('region', { name: 'Notifications', exact: true })
      .getByText('Saved', { exact: true }),
  ).toBeVisible();
  await page.goto(`${path}/1`);
  await expect(
    detailPage.value('Opening time').locator('time'),
  ).toHaveAttribute('datetime', '10:07:45');
  await page.goto(`${path}/create`);
  await formPage.title.fill('Temporal journey');
  await formPage.number('Quantity').fill('1');
  await formPage.setTemporalDate('Published on', '2026-11-03');
  await formPage.setTemporalDate('Published at', '2026-11-04');
  await formPage.setTime('Published at time', '00:07:45');
  await formPage.setTime('Opening time', '00:00');
  await formPage.save();
  await expect(page).toHaveURL(/primitive-posts\/\d+\/edit$/);
  const edit = page.url();
  await page.reload();
  await expect(formPage.temporalTime('Published at time')).toHaveValue(
    '00:07:45',
  );
  await expect(formPage.temporalTime('Opening time')).toHaveValue('00:00');
  await page.goto(edit.replace(/\/edit$/, ''));
  await expect(detailPage.value('Published at')).toHaveText(
    '4 November 2026, 00:07:45',
  );
  await expect(
    detailPage.value('Published at').locator('time'),
  ).toHaveAttribute('datetime', '2026-11-04T00:07:45+01:00');
  await expect(
    detailPage.value('Opening time').locator('time'),
  ).toHaveAttribute('datetime', '00:00:00');
  const index = new ResourceIndexPage(page, path);
  await index.goto();
  await index.next();
  await expect(index.row('Temporal journey').locator('time')).toHaveText([
    '3 November 2026',
    '4 November 2026, 00:07:45',
    '00:00:00',
  ]);
  await page.goto(edit);
  await formPage.clearTemporal('Published at');
  await formPage.clearTemporal('Opening time');
  const cleared = page.waitForResponse((r) => r.request().method() === 'PATCH');
  await formPage.save();
  await cleared;
  await page.goto(edit.replace(/\/edit$/, ''));
  await expect(detailPage.value('Published at')).toHaveText('—');
  await expect(detailPage.value('Opening time')).toHaveText('—');
});

test('server errors retain temporal input until the ordinary Form succeeds', async ({
  page,
  formPage,
}) => {
  await page.goto(`${path}/1/edit`);
  const submissions = trackSubmissions(page, 'PATCH', `${path}/1`);
  await formPage.title.fill('');
  await formPage.setTime('Published at time', '13:07:45');
  await formPage.save();
  await expect(
    formPage.surface.getByText('The Title field is required.', { exact: true }),
  ).toBeVisible();
  await expect(formPage.temporalTime('Published at time')).toHaveValue(
    '13:07:45',
  );
  expect(submissions).toHaveLength(1);
  await formPage.title.fill('Corrected temporal');
  const saved = page.waitForResponse((r) => r.request().method() === 'PATCH');
  await formPage.save();
  await saved;
  await page.reload();
  await expect(formPage.title).toHaveValue('Corrected temporal');
  await expect(formPage.temporalTime('Published at time')).toHaveValue(
    '13:07:45',
  );
  expect(submissions).toHaveLength(2);
});

test.describe('western browser timezone', () => {
  test.use({ timezoneId: 'America/Los_Angeles' });
  test('temporal filters apply, reload, edit and remove without shifting a calendar token', async ({
    page,
    formPage,
  }) => {
    const index = new ResourceIndexPage(page, path);
    await index.goto();
    await index.addFilter('Published on');
    await formPage.setTemporalDate('Published on', '2026-10-22');
    await index.apply.click();
    await expect(index.rows).toHaveCount(15);
    await expect(index.searchField).toContainText('2026-10-22');
    await page.reload();
    await index.showAdvanced();
    await expect(index.rows).toHaveCount(15);
    await expect(index.searchField).toContainText('2026-10-22');
    await index.editFilter('Published on: is');
    await formPage.setTemporalDate('Published on', '2026-10-21');
    await index.apply.click();
    await expect(index.rows).toHaveCount(0);
    await index.removeFilter('Published on: is');
    await index.addFilter('Published at');
    await formPage.setTemporalDate('Published at', '2026-11-03');
    await formPage.setTime('Published at time', '10:07:45 AM');
    await index.apply.click();
    await expect(index.rows).toHaveCount(1);
    await expect(index.row('Foundation post 04')).toBeVisible();
    expect(index.criteria()[0].value).toEqual({
      type: 'custom',
      value: '"2026-11-03T10:07:45"',
    });
    await page.reload();
    await expect(index.row('Foundation post 04')).toBeVisible();
    await index.removeFilter('Published at: is');
    await index.addFilter('Opening time');
    await formPage.setTime('Time', '10:07 AM');
    await index.apply.click();
    await expect(index.rows).toHaveCount(3);
    await page.reload();
    await expect(index.rows).toHaveCount(3);
    expect(index.criteria()[0].value).toEqual({ type: 'time', value: '10:07' });
    await index.removeFilter('Opening time: is');
    await expect(index.rows).toHaveCount(25);
  });
});

test('invalid calendar URL tokens keep the server error and can be opened, cancelled and corrected', async ({
  page,
  formPage,
}) => {
  await page.clock.setFixedTime(new Date('2026-11-03T12:00:00Z'));
  const index = new ResourceIndexPage(page, path);
  const errors: string[] = [];
  page.on('pageerror', (error) => errors.push(error.message));
  for (const [field, label, invalid, corrected] of [
    ['published_on', 'Published on', '2026-02-30', '2026-10-22'],
    ['published_on', 'Published on', '2026-11-03T10:07:45', '2026-10-22'],
    ['published_at', 'Published at', '2026-02-30T10:07:45', '2026-11-03'],
  ]) {
    const criteria = [
      {
        field,
        operator: 'is',
        value: { type: 'custom', value: JSON.stringify(invalid) },
      },
    ];
    await page.goto(
      `${path}?${new URLSearchParams({ filters: JSON.stringify(criteria) })}`,
    );
    const error = page
      .getByRole('main')
      .getByText(new RegExp(`^${label}: The ${label} field must match`));
    await expect(error).toBeVisible();
    await expect(page.getByRole('table')).toHaveCount(0);
    await index.editFilter(`${label}: is`);
    await expect(formPage.temporalDate(label)).toHaveValue('');
    await page
      .getByRole('button', { name: 'Open calendar', exact: true })
      .click();
    await expect(page.getByRole('grid')).toBeVisible();
    await expect(error).toBeVisible();
    expect(index.criteria()).toEqual(criteria);
    await page
      .getByRole('button', { name: 'Tuesday, November 3, 2026', exact: true })
      .click();
    await expect(page.getByRole('grid')).toBeHidden();
    await expect(error).toBeVisible();
    expect(index.criteria()).toEqual(criteria);
    await page.getByRole('button', { name: 'Cancel', exact: true }).click();
    await expect(index.searchField).toContainText(
      field === 'published_at' ? invalid.replace('T', ' ') : invalid,
    );
    expect(index.criteria()).toEqual(criteria);
    await index.editFilter(`${label}: is`);
    await formPage.setTemporalDate(label, corrected);
    if (field === 'published_at')
      await formPage.setTime('Published at time', '10:07:45 AM');
    await index.apply.click();
    await expect(error).toBeHidden();
    await expect(index.rows).toHaveCount(field === 'published_at' ? 1 : 15);
  }
  expect(errors).toEqual([]);
});

test('Edit Dialog uses the same native temporal fields and persists the changed instant', async ({
  page,
  formPage,
  dialogForm,
}) => {
  const index = new ResourceIndexPage(page, path);
  await index.goto();
  await index.action('Edit in dialog', 'Foundation post 03');
  await expect(dialogForm.root).toBeVisible();
  await formPage.setTime('Published at time', '10:08:44');
  const saved = page.waitForResponse((r) => r.request().method() === 'PATCH');
  await dialogForm.save();
  await saved;
  await expect(dialogForm.root).toBeHidden();
  await index.action('Edit in dialog', 'Foundation post 03');
  await expect(formPage.temporalTime('Published at time')).toHaveValue(
    '10:08:44',
  );
  await dialogForm.cancel();
});

test.describe('touch temporal controls', () => {
  test.use({
    viewport: { width: 390, height: 844 },
    hasTouch: true,
    isMobile: true,
  });
  test('adaptive sheet edits time in both themes and adaptive-native exposes the native clock input', async ({
    page,
    formPage,
  }) => {
    await page.goto(`${path}/1/edit`);
    const shell = new AppShell(page);
    for (const mode of ['Light', 'Dark'] as const) {
      await shell.mode(mode);
      await formPage.temporalTime('Published at time').tap();
      const sheet = page.getByRole('dialog');
      await expect(sheet).toBeVisible();
      const minutes = sheet.getByRole('listbox', {
        name: 'Minute',
        exact: true,
      });
      await minutes.press('ArrowDown');
      await sheet.getByRole('button', { name: 'Save', exact: true }).click();
      await expect(sheet).toBeHidden();
    }
    const native = page.locator('input[type="time"]');
    await expect(native).toHaveCount(1);
    await native.fill('09:15');
    await native.press('Tab');
    const saved = page.waitForResponse((r) => r.request().method() === 'PATCH');
    await formPage.save();
    await saved;
    await page.reload();
    await expect(native).toHaveValue('09:15');
    await expect(formPage.temporalTime('Published at time')).toHaveValue(
      '00:09:45',
    );
    expect(
      await page.evaluate(
        () => document.documentElement.scrollWidth <= innerWidth,
      ),
    ).toBe(true);
  });
});

test('DateTime preset confirms the selected time before immediate Save', async ({
  page,
  formPage,
}) => {
  await page.goto(`${path}/3/edit`);
  const input = formPage.temporalTime('Published at time');
  await input.click();
  await page.getByRole('option', { name: '14:15:00', exact: true }).click();
  const saved = page.waitForResponse(
    (response) => response.request().method() === 'PATCH',
  );
  await formPage.save();
  expect((await saved).request().postDataJSON().published_at).toMatch(
    /T14:15:00$/,
  );
  await page.reload();
  await expect(input).toHaveValue('14:15:00');
});

for (const [label, draft, correction, field] of [
  ['Published on', '2026-02-30', '2026-11-05', 'published_on'],
  ['Published at', '2026-', '2026-11-05', 'published_at'],
  ['Opening time', '25:00', '14:15', 'opens_at'],
  ['Published at time', '25:00', '14:15', 'published_at'],
] as const) {
  for (const gesture of ['click', 'Enter'] as const) {
    test(`${label} corrects native feedback before ${gesture} and persists the correction`, async ({
      page,
      formPage,
    }) => {
      await page.goto(`${path}/3/edit`);
      const isTime = label === 'Opening time' || label === 'Published at time';
      const input = isTime
        ? formPage.temporalTime(label)
        : formPage.temporalDate(label);
      const descriptions = await input.getAttribute('aria-describedby');
      await input.fill(draft);
      if (isTime) await input.press('Escape');
      await input.press('Tab');
      await formPage.expectNativeRejection(input, descriptions);
      await input.fill(correction);
      if (isTime) await input.press('Escape');
      const saved = page.waitForResponse(
        (response) => response.request().method() === 'PATCH',
      );
      if (gesture === 'click') await formPage.save();
      else {
        await input.press('Enter');
        if (!isTime) await input.press('Enter');
      }
      const value = (await saved).request().postDataJSON()[field];
      expect(value).toMatch(isTime ? /14:15(?::00)?$/ : /^2026-11-05/);
      await page.reload();
      await expect(input).toHaveValue(
        label === 'Published at'
          ? 'November 5, 2026'
          : label === 'Published at time'
            ? '14:15:00'
            : correction,
      );
      await expect(input).not.toHaveAttribute('aria-invalid', 'true');
    });
  }
}
