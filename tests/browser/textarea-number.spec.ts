import { test, expect, trackSubmissions } from './fixtures';
import { ResourceIndexPage } from './pages/ResourceIndexPage';
import { ActionDialog } from './pages/ActionDialog';
import { ResourcePanel } from './pages/ResourcePanel';

test('multiline create and immediate numeric click/Enter submit preserve confirmed values', async ({
  page,
  formPage,
}) => {
  await page.goto('/admin/primitive-posts/create');
  await page
    .getByRole('textbox', { name: 'Title', exact: true })
    .fill('Numeric journey');
  const description = page.getByRole('textbox', {
    name: 'Description',
    exact: true,
  });
  await description.fill('First line');
  await description.press('Enter');
  await description.pressSequentially('Second line');
  await expect(description).toHaveValue('First line\nSecond line');
  await formPage.number('Quantity').fill('0');
  await formPage.number('Rating').fill('1.3');
  await formPage.save();
  await expect(page).toHaveURL(/primitive-posts\/\d+\/edit$/);
  await page.reload();
  await expect(formPage.number('Quantity')).toHaveValue('0');
  await expect(formPage.number('Rating')).toHaveValue('1.3');
  await expect(description).toHaveValue('First line\nSecond line');
  await formPage.number('Quantity').fill('7');
  const saved = page.waitForResponse(
    (r) =>
      r.request().method() === 'PATCH' && r.url().includes('/primitive-posts/'),
  );
  await formPage.number('Quantity').press('Enter');
  await saved;
  await page.reload();
  await expect(formPage.number('Quantity')).toHaveValue('7');
});

test('JSON dialog saves the latest number without an artificial blur', async ({
  page,
  dialogForm,
}) => {
  const index = new ResourceIndexPage(page, '/admin/primitive-posts');
  await index.goto();
  await index.action('Edit in dialog', 'Foundation post 03');
  await dialogForm.number('Rating').fill('2.3');
  await dialogForm.save();
  await expect(dialogForm.root).not.toBeVisible();
  await index.action('Edit in dialog', 'Foundation post 03');
  await expect(dialogForm.number('Rating')).toHaveValue('2.3');
});

test('validation preserves drafts, distinguishes null and zero, and commits native bounds', async ({
  page,
  formPage,
}) => {
  await page.goto('/admin/primitive-posts/3/edit');
  const submissions = trackSubmissions(page, 'PATCH', '/primitive-posts/3');
  await page.getByRole('textbox', { name: 'Title', exact: true }).fill('');
  await page
    .getByRole('textbox', { name: 'Description', exact: true })
    .fill('Retained\ncontent');
  await formPage.number('Quantity').fill('');
  await formPage.number('Rating').fill('');
  await formPage.save();
  await expect(
    formPage.surface.getByText('The Quantity field is required.', {
      exact: true,
    }),
  ).toBeVisible();
  await expect(
    page.getByRole('textbox', { name: 'Description', exact: true }),
  ).toHaveValue('Retained\ncontent');
  await expect(formPage.number('Rating')).toHaveValue('');
  expect(submissions).toHaveLength(1);
  await page
    .getByRole('textbox', { name: 'Title', exact: true })
    .fill('Repaired');
  await formPage.number('Quantity').fill('-2');
  await formPage.number('Rating').fill('9');
  const saved = page.waitForResponse((r) => r.request().method() === 'PATCH');
  await formPage.save();
  await saved;
  await page.reload();
  await expect(formPage.number('Quantity')).toHaveValue('0');
  await expect(formPage.number('Rating')).toHaveValue('5');
  await expect(formPage.title).toHaveValue('Repaired');
  await expect(
    page.getByRole('textbox', { name: 'Description', exact: true }),
  ).toHaveValue('Retained\ncontent');
  expect(submissions).toHaveLength(2);
  await page.getByRole('button', { name: 'Clear Rating', exact: true }).click();
  const cleared = page.waitForResponse((r) => r.request().method() === 'PATCH');
  await formPage.save();
  await cleared;
  await page.reload();
  await expect(formPage.number('Rating')).toHaveValue('');
  expect(submissions).toHaveLength(3);
});

test('panel and Action parameters share numeric commit and validation', async ({
  page,
}) => {
  const index = new ResourceIndexPage(page, '/admin/primitive-posts');
  const panel = new ResourcePanel(page);
  await index.goto();
  await index.action('Edit in panel', 'Foundation post 03');
  await panel.number('Quantity').fill('12');
  const saved = page.waitForResponse((r) => r.request().method() === 'PATCH');
  await panel.saveButton.click();
  await saved;
  await expect(panel.root).not.toBeVisible();
  await index.action('Set quantity', 'Foundation post 03');
  const actionDialog = new ActionDialog(page);
  const dialog = actionDialog.surface;
  const submissions = trackSubmissions(page, 'POST', '/_actions/set-quantity');
  await dialog
    .getByRole('spinbutton', { name: 'Quantity', exact: true })
    .fill('');
  await actionDialog.submit('Set quantity');
  const status = dialog.locator('.astryx-field-status');
  await expect(status).toBeVisible();
  await expect(status).toHaveText('The Quantity field is required.');
  expect(submissions).toHaveLength(1);
  await dialog
    .getByRole('spinbutton', { name: 'Quantity', exact: true })
    .fill('14');
  await actionDialog.submit('Set quantity');
  await expect(dialog).not.toBeVisible();
  await page.reload();
  await index.action('Edit in panel', 'Foundation post 03');
  await expect(panel.number('Quantity')).toHaveValue('14');
  expect(submissions).toHaveLength(2);
});

test.describe('compact touch presentation', () => {
  test.use({
    viewport: { width: 390, height: 844 },
    hasTouch: true,
    isMobile: true,
  });
  test('localized numeric readings and compact form keep zero and absence distinct', async ({
    page,
    detailPage,
  }) => {
    const index = new ResourceIndexPage(page, '/localization/primitive-posts');
    await index.goto();
    await expect(index.row('Foundation post 01')).toContainText('0');
    await expect(index.row('Foundation post 01')).toContainText('—');
    await expect(index.row('Foundation post 03')).toContainText('1,3');
    await page.goto('/localization/primitive-posts/3');
    await expect(detailPage.value('Quantità')).toHaveText('10');
    await expect(detailPage.value('Valutazione')).toHaveText('1.3 / 5');
    await page.goto('/localization/primitive-posts/3/edit');
    await expect(
      page.getByRole('spinbutton', { name: 'Valutazione', exact: true }),
    ).toHaveValue('1.3');
    await page
      .getByRole('spinbutton', { name: 'Quantità', exact: true })
      .fill('0');
    const rating = page.getByRole('spinbutton', {
      name: 'Valutazione',
      exact: true,
    });
    await rating.tap();
    await expect(rating).toHaveValue('1,3');
    await rating.fill('2,3');
    const saved = page.waitForResponse(
      (response) => response.request().method() === 'PATCH',
    );
    await page
      .getByRole('button', { name: 'Salva modifiche', exact: true })
      .tap();
    await saved;
    await page.reload();
    await expect(rating).toHaveValue('2.3');
    await page.screenshot({
      path: test.info().outputPath('textarea-number-mobile.png'),
      fullPage: true,
    });
  });
});

for (const surface of ['page', 'dialog', 'action'] as const) {
  for (const gesture of ['click', 'Enter'] as const) {
    test(`${surface} corrects native numeric feedback before ${gesture} and persists the correction`, async ({
      page,
      formPage,
      dialogForm,
    }) => {
      const index = new ResourceIndexPage(page, '/admin/primitive-posts');
      const action = new ActionDialog(page);
      if (surface === 'page') await page.goto('/admin/primitive-posts/3/edit');
      else {
        await index.goto();
        await index.action(
          surface === 'dialog' ? 'Edit in dialog' : 'Set quantity',
          'Foundation post 03',
        );
      }
      const input = page.getByRole('spinbutton', {
        name: 'Quantity',
        exact: true,
      });
      const descriptions = await input.getAttribute('aria-describedby');
      await input.fill('invalid');
      await input.press('Tab');
      await formPage.expectNativeRejection(input, descriptions);
      await input.fill('17');
      const saved = page.waitForResponse((response) =>
        ['POST', 'PATCH'].includes(response.request().method()),
      );
      if (gesture === 'Enter') await input.press('Enter');
      else if (surface === 'page') await formPage.save();
      else if (surface === 'dialog') await dialogForm.save();
      else await action.submit('Set quantity');
      expect((await saved).request().postDataJSON()).toMatchObject(
        surface === 'action' ? { data: { quantity: 17 } } : { quantity: 17 },
      );
      await page.goto('/admin/primitive-posts/3/edit');
      await expect(formPage.number('Quantity')).toHaveValue('17');
      await expect(formPage.number('Quantity')).not.toHaveAttribute(
        'aria-invalid',
        'true',
      );
    });
  }
}

for (const surface of ['dialog', 'action'] as const) {
  test(`${surface} discards an invalid draft on cancel and reopens a usable form`, async ({
    page,
    formPage,
    dialogForm,
  }) => {
    const index = new ResourceIndexPage(page, '/admin/primitive-posts');
    const action = new ActionDialog(page);
    const label = surface === 'dialog' ? 'Edit in dialog' : 'Set quantity';
    await index.goto();
    await index.action(label, 'Foundation post 03');
    const input = page.getByRole('spinbutton', {
      name: 'Quantity',
      exact: true,
    });
    const descriptions = await input.getAttribute('aria-describedby');
    await input.fill('invalid');
    await input.press('Tab');
    await formPage.expectNativeRejection(input, descriptions);
    if (surface === 'dialog') await dialogForm.cancel();
    else await action.cancel();
    await index.action(label, 'Foundation post 03');
    await expect(input).not.toHaveAttribute('aria-invalid', 'true');
    await input.fill('18');
    const saved = page.waitForResponse((response) =>
      ['POST', 'PATCH'].includes(response.request().method()),
    );
    await input.press('Enter');
    expect((await saved).request().postDataJSON()).toMatchObject(
      surface === 'action' ? { data: { quantity: 18 } } : { quantity: 18 },
    );
    await page.goto('/admin/primitive-posts/3/edit');
    await expect(formPage.number('Quantity')).toHaveValue('18');
  });
}
