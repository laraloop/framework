import { readFileSync } from 'node:fs';
import { test, expect } from './fixtures';
import { uploads } from './environment.mjs';
import { ResourceIndexPage } from './pages/ResourceIndexPage';
import { ResourcePanel } from './pages/ResourcePanel';
import { ResourceRelationPage } from './pages/ResourceRelationPage';

test.use({ seeder: 'FileUploadsSeeder' });
const path = '/admin/file-attachments';
const documentUpload = {
  name: 'Browser notes.txt',
  mimeType: 'text/plain',
  buffer: Buffer.from('A private browser document.\n'),
};
const image = () => ({
  name: 'Browser cover.png',
  mimeType: 'image/png',
  buffer: readFileSync(uploads + '/demo/cover.png'),
});

test('page Create keeps uploads local until Save and downloads without row navigation', async ({
  page,
  formPage,
  detailPage,
}) => {
  const index = new ResourceIndexPage(page, path);
  await index.goto();
  await index.create();
  await page
    .getByRole('textbox', { name: 'Name', exact: true })
    .fill('Browser attachment');
  await formPage.searchRelation('Post', 'File and image review');
  await formPage.chooseRelation('File and image review');
  await formPage.openTab('Files');
  let writes = 0;
  page.on('request', (request) => {
    if (request.method() === 'POST' && request.url().includes(path)) writes++;
  });
  await formPage.chooseFile('Document', documentUpload);
  await formPage.chooseFile('Cover', image());
  await expect(
    page.getByRole('img', { name: 'Cover', exact: true }),
  ).toHaveAttribute('src', /^blob:/);
  expect(writes).toBe(0);
  const request = page.waitForRequest(
    (request) => request.method() === 'POST' && request.url().endsWith(path),
  );
  await formPage.save();
  expect((await request).headers()['content-type']).toContain(
    'multipart/form-data',
  );
  await expect(page).toHaveURL(/\/file-attachments\/\d+\/edit$/);
  expect(writes).toBe(1);
  await index.goto();
  const download = page.waitForEvent('download');
  await index
    .row('Browser attachment')
    .getByRole('link', { name: documentUpload.name, exact: true })
    .click();
  expect((await download).suggestedFilename()).toBe(documentUpload.name);
  await expect(page).toHaveURL(path);
  await index.view('Browser attachment');
  await expect(
    page.getByRole('link', { name: documentUpload.name, exact: true }),
  ).toBeVisible();
  await expect
    .poll(() =>
      page
        .locator('img')
        .evaluateAll(
          (images) =>
            images.length > 0 &&
            images.every(
              (image) =>
                image instanceof HTMLImageElement &&
                image.complete &&
                image.naturalWidth > 0,
            ),
        ),
    )
    .toBe(true);
  void detailPage;
});

test('page validation retains the actual File, reveals its tab and retries normally', async ({
  page,
  formPage,
}) => {
  const index = new ResourceIndexPage(page, path);
  await index.goto();
  await index.action('Edit', 'File review attachment');
  await page.getByRole('textbox', { name: 'Name', exact: true }).fill('');
  await formPage.openTab('Files');
  await formPage.chooseFile('Document', documentUpload);
  await formPage.save();
  await expect(formPage.tab('Details')).toHaveAttribute(
    'aria-selected',
    'true',
  );
  await page
    .getByRole('textbox', { name: 'Name', exact: true })
    .fill('Retained upload');
  await formPage.openTab('Files');
  await expect(formPage.fileField('Document')).toContainText(
    documentUpload.name,
  );
  await formPage.chooseFile('Cover', {
    name: 'too-wide.png',
    mimeType: 'image/png',
    buffer: readFileSync('tests/browser/fixtures/wide-cover.png'),
  });
  await formPage.openTab('Details');
  await formPage.save();
  await expect(formPage.tab('Files')).toHaveAttribute('aria-selected', 'true');
  await expect(formPage.fileField('Cover')).toContainText(
    /invalid image dimensions/i,
  );
  await formPage.chooseFile('Cover', image());
  await formPage.save();
  await expect(
    page
      .getByRole('region', { name: 'Notifications' })
      .getByText('Saved', { exact: true }),
  ).toBeVisible();
  await formPage.openTab('Files');
  await expect(
    page.getByRole('link', { name: documentUpload.name, exact: true }),
  ).toBeVisible();
});

test('Edit keep, undo, remove and multipart empty arrays preserve the intended data', async ({
  page,
  formPage,
}) => {
  const index = new ResourceIndexPage(page, path);
  await index.goto();
  await index.action('Edit', 'File review attachment');
  await expect(page).toHaveURL(/\/file-attachments\/\d+\/edit$/);
  const editUrl = page.url();
  await formPage.save();
  await expect(page).toHaveURL(editUrl);
  await formPage.removeToken('Tags', 'review');
  await formPage.removeToken('Tags', 'files');
  await formPage.openTab('Files');
  await formPage.chooseFile('Document', documentUpload);
  await page
    .getByRole('button', { name: 'Undo file change', exact: true })
    .click();
  await expect(
    page.getByRole('link', { name: 'Review document.txt', exact: true }),
  ).toBeVisible();
  await formPage.chooseFile('Document', documentUpload);
  await page
    .getByRole('button', {
      name: 'Remove Review cover.png — Cover',
      exact: true,
    })
    .click();
  const request = page.waitForRequest(
    (request) =>
      request.method() === 'POST' &&
      request.url() === editUrl.replace(/\/edit$/, ''),
  );
  await formPage.save();
  expect((await request).headers()['content-type']).toContain(
    'multipart/form-data',
  );
  await expect(
    page
      .getByRole('region', { name: 'Notifications' })
      .getByText('Saved', { exact: true }),
  ).toBeVisible();
  await page.reload();
  await expect(
    formPage.tokenizer('Tags').getByRole('button', { name: /^Remove / }),
  ).toHaveCount(0);
  await formPage.openTab('Files');
  await expect(
    page.getByRole('img', { name: 'Cover', exact: true }),
  ).toHaveCount(0);
  await expect(
    page.getByRole('link', { name: documentUpload.name, exact: true }),
  ).toBeVisible();
  await page.getByRole('button', { name: 'Remove file', exact: true }).click();
  await formPage.save();
  await expect(formPage.fileField('Document')).toContainText(/required/i);
});

test('Dialog useHttp retains File after 422 then saves a multipart edit', async ({
  page,
  dialogForm,
}) => {
  const index = new ResourceIndexPage(page, path);
  await index.goto();
  await index.action('Edit in dialog', 'File review attachment');
  await dialogForm.fill('Name', '');
  await dialogForm.openTab('Files');
  await dialogForm.chooseFile('Document', documentUpload);
  await dialogForm.save();
  await expect(dialogForm.tab('Details')).toHaveAttribute(
    'aria-selected',
    'true',
  );
  await dialogForm.fill('Name', 'Dialog attachment');
  await dialogForm.openTab('Files');
  await expect(dialogForm.fileField('Document')).toContainText(
    documentUpload.name,
  );
  await dialogForm.save();
  await expect(dialogForm.root).toHaveCount(0);
  await expect(
    index
      .row('Dialog attachment')
      .getByRole('link', { name: documentUpload.name, exact: true }),
  ).toBeVisible();
});

test('Panel dirty discard revokes local previews and a later save uses the new selection', async ({
  page,
  formPage,
}) => {
  const panel = new ResourcePanel(page);
  const index = new ResourceIndexPage(page, path);
  await index.goto();
  await page.evaluate(() => {
    const created: string[] = [],
      revoked: string[] = [];
    const create = URL.createObjectURL.bind(URL),
      revoke = URL.revokeObjectURL.bind(URL);
    URL.createObjectURL = (blob) => {
      const url = create(blob);
      created.push(url);
      return url;
    };
    URL.revokeObjectURL = (url) => {
      revoked.push(url);
      revoke(url);
    };
    Object.assign(window, { uploadUrls: { created, revoked } });
  });
  await index.action('Edit in panel', 'File review attachment');
  await formPage.openTab('Files');
  await formPage.chooseFile('Cover', image());
  await expect(
    panel.root.getByRole('img', { name: 'Cover', exact: true }),
  ).toHaveAttribute('src', /^blob:/);
  await panel.close();
  await panel.discard();
  await expect(panel.root).toHaveCount(0);
  await expect
    .poll(() =>
      page.evaluate(() => {
        const urls = (
          window as unknown as {
            uploadUrls: { created: string[]; revoked: string[] };
          }
        ).uploadUrls;
        return urls.created.every((url) => urls.revoked.includes(url));
      }),
    )
    .toBe(true);
  await index.action('Edit in panel', 'File review attachment');
  await formPage.openTab('Files');
  await expect(
    panel.root.getByRole('img', { name: 'Cover', exact: true }),
  ).not.toHaveAttribute('src', /^blob:/);
  await formPage.chooseFile('Cover', image());
  await panel.saveButton.click();
  await expect(panel.root).toHaveCount(0);
});

test('Related upload fixes the parent, returns to Files and serves Table and Detail', async ({
  page,
  formPage,
  detailPage,
}) => {
  const index = new ResourceIndexPage(page, '/admin/file-posts');
  await index.goto();
  await index.view('File and image review');
  await detailPage.relation('Files');
  const relation = new ResourceRelationPage(page);
  await relation.create();
  await expect(formPage.relationInput('Post')).toBeDisabled();
  await page
    .getByRole('textbox', { name: 'Name', exact: true })
    .fill('Related upload');
  await formPage.openTab('Files');
  await formPage.chooseFile('Document', documentUpload);
  await formPage.save();
  await expect(page).toHaveURL(/\/file-posts\/\d+\/attachments$/);
  const download = page.waitForEvent('download');
  await relation
    .row('Related upload')
    .getByRole('link', { name: documentUpload.name, exact: true })
    .click();
  expect((await download).suggestedFilename()).toBe(documentUpload.name);
  await relation.rowAction('Related upload', 'View');
  await expect(
    page.getByRole('link', { name: documentUpload.name, exact: true }),
  ).toBeVisible();
});

test('missing files remain replaceable and URL images still render independently', async ({
  page,
  formPage,
}) => {
  const index = new ResourceIndexPage(page, path);
  await index.goto();
  await index.action('Edit', 'Missing file example');
  await formPage.openTab('Files');
  const url = await page
    .getByRole('link', { name: 'Missing document.txt', exact: true })
    .getAttribute('href');
  expect((await page.request.get(url!)).status()).toBe(404);
  await formPage.chooseFile('Document', documentUpload);
  await formPage.save();
  await expect(
    page
      .getByRole('region', { name: 'Notifications' })
      .getByText('Saved', { exact: true }),
  ).toBeVisible();
  await formPage.openTab('Files');
  await expect(
    page.getByRole('link', { name: documentUpload.name, exact: true }),
  ).toBeVisible();
  await page.goto('/admin/presentation-posts');
  await expect(
    page.locator('img[src="/images/presentation-example.svg"]').first(),
  ).toBeVisible();
});

test('horizontal labels keep File, Image and the following Text aligned, including errors and mobile collapse', async ({
  page,
  formPage,
}) => {
  await page.setViewportSize({ width: 1280, height: 900 });
  const index = new ResourceIndexPage(
    page,
    '/admin/horizontal-file-attachments',
  );
  await index.goto();
  await index.action('Edit', 'File review attachment');
  const documentControl = formPage
    .fileField('Document')
    .locator('.astryx-file-input');
  const coverControl = formPage
    .fileField('Cover')
    .locator('.astryx-file-input');
  const documentLabel = formPage.fileField('Document').locator('label').first();
  const coverLabel = formPage.fileField('Cover').locator('label').first();
  const name = page.locator('.astryx-text-input').filter({
    has: page.getByRole('textbox', { name: 'Name', exact: true }),
  });
  async function expectAligned() {
    const doc = (await documentControl.boundingBox())!;
    const cover = (await coverControl.boundingBox())!;
    const text = (await name.boundingBox())!;
    const docLabel = (await documentLabel.boundingBox())!;
    const imageLabel = (await coverLabel.boundingBox())!;
    const image = (await page
      .getByRole('img', { name: 'Cover', exact: true })
      .boundingBox())!;
    expect(Math.abs(doc.x - cover.x)).toBeLessThanOrEqual(1);
    expect(Math.abs(doc.x - text.x)).toBeLessThanOrEqual(1);
    expect(Math.abs(docLabel.x - imageLabel.x)).toBeLessThanOrEqual(1);
    expect(docLabel.x + docLabel.width).toBeLessThan(doc.x);
    expect(cover.y).toBeGreaterThan(doc.y + doc.height);
    expect(text.y).toBeGreaterThanOrEqual(image.y + image.height);
  }
  await expectAligned();
  await page.getByRole('button', { name: 'Remove file', exact: true }).click();
  await formPage.save();
  await expect(formPage.fileField('Document')).toContainText(/required/i);
  await expectAligned();
  await page
    .getByRole('button', { name: 'Undo file change', exact: true })
    .click();
  await expect(
    page.getByRole('link', { name: 'Review document.txt', exact: true }),
  ).toBeVisible();
  await page.setViewportSize({ width: 390, height: 844 });
  await expect(async () => {
    const doc = (await documentControl.boundingBox())!;
    const label = (await documentLabel.boundingBox())!;
    expect(label.y + label.height).toBeLessThan(doc.y);
    expect(Math.abs(label.x - doc.x)).toBeLessThanOrEqual(1);
  }).toPass();
  expect(
    await page.evaluate(
      () => document.documentElement.scrollWidth <= innerWidth,
    ),
  ).toBe(true);
});

test.describe('touch file controls', () => {
  test.use({ hasTouch: true, viewport: { width: 390, height: 844 } });
  test('mobile native input and dropzone support keyboard, light and dark layouts', async ({
    page,
    formPage,
  }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.emulateMedia({ colorScheme: 'dark' });
    const index = new ResourceIndexPage(page, path);
    await index.goto();
    await index.action('Edit', 'File review attachment');
    await formPage.tab('Files').press('Enter');
    const remove = page.getByRole('button', {
      name: 'Remove Review cover.png — Cover',
      exact: true,
    });
    await expect(remove.locator('..')).toHaveCSS('opacity', '1');
    await page.screenshot({
      path: 'apps/playground/storage/framework/testing/041-cover-touch.png',
    });
    await remove.tap();
    await expect(
      page.getByText('The file will be removed when you save.', {
        exact: true,
      }),
    ).toBeVisible();
    await page
      .getByRole('button', { name: 'Undo file change', exact: true })
      .tap();
    await expect(
      page.getByRole('img', { name: 'Cover', exact: true }),
    ).toBeVisible();
    await formPage.chooseFile('Cover', image());
    await expect(
      page.getByRole('img', { name: 'Cover', exact: true }),
    ).toHaveAttribute('src', /^blob:/);
    expect(
      await page.evaluate(
        () => document.documentElement.scrollWidth <= innerWidth,
      ),
    ).toBe(true);
    await page.screenshot({
      path: 'apps/playground/storage/framework/testing/041-mobile-dark.png',
    });
    await page.emulateMedia({ colorScheme: 'light' });
    await page
      .getByRole('button', { name: 'Undo file change', exact: true })
      .press('Enter');
    await expect(
      page.getByRole('img', { name: 'Cover', exact: true }),
    ).not.toHaveAttribute('src', /^blob:/);
    await page.screenshot({
      path: 'apps/playground/storage/framework/testing/041-mobile-light.png',
    });
  });
});
