import { test, expect } from './fixtures';
import { ResourceIndexPage } from './pages/ResourceIndexPage';
import { ResourceRelationPage } from './pages/ResourceRelationPage';
import { AppShell } from './pages/AppShell';
import { ResourcePanel } from './pages/ResourcePanel';

const path = '/admin/relation-posts';
const title = 'A Relation field review';
test.use({ seeder: 'RelationFieldsSeeder' });

test('page Create selects from successive searches and persists independent relation readings', async ({
  page,
  formPage,
  detailPage,
}) => {
  const index = new ResourceIndexPage(page, path);
  await index.goto();
  await index.create();
  await formPage.fillTitle('A Browser relations');
  await formPage.searchRelation('Author', 'Editor');
  await formPage.chooseRelation('Editor');
  await formPage.openTab('Tags and file');
  let writes = 0;
  page.on('request', (r) => {
    if (r.method() === 'POST' && r.url().includes(path)) writes++;
  });
  await formPage.addRelatedToken('Tags', 'Design');
  await formPage.addRelatedToken('Tags', 'Engineering');
  expect(writes).toBe(0);
  await expect(formPage.tokenizer('Tags')).toContainText('Design');
  await formPage.save();
  await expect(page).toHaveURL(/\/relation-posts\/\d+\/edit$/);
  expect(writes).toBe(1);
  await formPage.openTab('Tags and file');
  await expect(formPage.tokenizer('Tags')).toContainText('Engineering');
  await index.goto();
  await expect(index.row('A Browser relations')).toContainText('Tag: Design');
  await index.view('A Browser relations');
  await expect(detailPage.value('Author')).toContainText('Editor');
  await expect(detailPage.value('Tags')).toContainText('Tag: Engineering');
});

test('page validation preserves selected labels and inactive current values, then clear survives reload', async ({
  page,
  formPage,
}) => {
  const index = new ResourceIndexPage(page, path);
  await index.goto();
  await index.action('Edit', title);
  await formPage.fillTitle('');
  await formPage.openTab('Tags and file');
  await expect(formPage.tokenizer('Tags')).toContainText('Legacy');
  await formPage.removeToken('Tags', 'Design');
  await formPage.save();
  await expect(formPage.tab('Content')).toHaveAttribute(
    'aria-selected',
    'true',
  );
  await formPage.fillTitle(title);
  await formPage.openTab('Tags and file');
  await expect(formPage.tokenizer('Tags')).toContainText('Engineering');
  await expect(
    formPage
      .tokenizer('Tags')
      .getByRole('button', { name: 'Remove Design', exact: true }),
  ).toHaveCount(0);
  await formPage.addRelatedToken('Tags', 'Design');
  await formPage.save();
  await page.reload();
  await formPage.openTab('Tags and file');
  await expect(formPage.tokenizer('Tags')).toContainText('Design');
  await formPage.clearTokens('Tags');
  await formPage.save();
  await page.reload();
  await formPage.openTab('Tags and file');
  await expect(
    formPage.tokenizer('Tags').getByRole('button', { name: /^Remove / }),
  ).toHaveCount(0);
});

test('Dialog uses the same remote selection and ordinary JSON validation and submit', async ({
  page,
  dialogForm,
  formPage,
}) => {
  const index = new ResourceIndexPage(page, path);
  await index.goto();
  await index.action('Create in dialog');
  await dialogForm.openTab('Tags and file');
  await formPage.addRelatedToken('Tags', 'Design');
  await dialogForm.save();
  await expect(dialogForm.tab('Content')).toHaveAttribute(
    'aria-selected',
    'true',
  );
  await dialogForm.fill('Title', 'A Dialog relation');
  await dialogForm.openTab('Tags and file');
  await expect(formPage.tokenizer('Tags')).toContainText('Design');
  await dialogForm.save();
  await expect(dialogForm.root).toHaveCount(0);
  await expect(index.row('A Dialog relation')).toContainText('Tag: Design');
});

test('panel selection is dirty, discard is safe, and Save updates the relation', async ({
  page,
  formPage,
}) => {
  const index = new ResourceIndexPage(page, path);
  const panel = new ResourcePanel(page);
  await index.goto();
  await index.action('Edit in panel', title);
  await formPage.openTab('Tags and file');
  await formPage.removeToken('Tags', 'Design');
  await panel.close();
  await panel.discard();
  await expect(panel.root).toHaveCount(0);
  await index.action('Edit in panel', title);
  await formPage.openTab('Tags and file');
  await expect(formPage.tokenizer('Tags')).toContainText('Design');
  await formPage.clearTokens('Tags');
  await panel.saveButton.click();
  await expect(panel.root).toHaveCount(0);
  await expect(index.row(title)).not.toContainText('Tag: Design');
});

test('HasMany Create pins the author and returns to the same relation', async ({
  page,
  formPage,
  detailPage,
}) => {
  const authors = new ResourceIndexPage(page, '/admin/relation-users');
  const related = new ResourceRelationPage(page);
  await authors.goto();
  await authors.view('Editor');
  await detailPage.relation('Posts');
  const origin = page.url();
  await related.create();
  await expect(formPage.relationInput('Author')).toBeDisabled();
  await formPage.fillTitle('A Related relation');
  await formPage.openTab('Tags and file');
  await formPage.addRelatedToken('Tags', 'Testing');
  await formPage.save();
  await expect(page).toHaveURL(origin);
  await expect(related.row('A Related relation')).toContainText('Tag: Testing');
});

test('relation Tokens preserve links, new tabs, non-interactive values and keyboard overflow', async ({
  page,
  detailPage,
}) => {
  const index = new ResourceIndexPage(page, path);
  await index.goto();
  await expect(index.row('C Empty relation')).toContainText('—');
  await expect(index.row('B Unavailable relation')).toContainText(
    'Record inaccessible',
  );
  const tagLink = index
    .row(title)
    .getByRole('link', { name: 'Tag: Design', exact: true });
  await expect(tagLink).toHaveClass(/astryx-token/);
  await expect(
    index.row(title).getByRole('button', { name: /^Remove / }),
  ).toHaveCount(0);
  const newTab = page.context().waitForEvent('page');
  await tagLink.click({ modifiers: ['ControlOrMeta'] });
  const opened = await newTab;
  await expect(opened).toHaveURL(/\/relation-tags\/\d+$/);
  await opened.close();
  await expect(page).toHaveURL(/\/relation-posts$/);
  await expect(
    page.getByRole('region', { name: 'Record panel', exact: true }),
  ).toHaveCount(0);
  const more = index
    .row(title)
    .getByRole('button', { name: /^Show \d+ more items$/ });
  await more.press('Enter');
  const popover = page.getByRole('dialog');
  await expect(popover).toContainText('Tag: Research');
  const research = popover
    .locator('.astryx-token')
    .filter({ hasText: 'Tag: Research' });
  await expect(research).toHaveCount(1);
  await expect(research).not.toHaveAttribute('href');
  await expect(research.getByRole('button')).toHaveCount(0);
  await expect(popover.getByRole('link').first()).toHaveClass(/astryx-token/);
  await expect(
    popover.getByRole('link', { name: 'Tag: Research', exact: true }),
  ).toHaveCount(0);
  await expect(
    page.getByRole('region', { name: 'Record panel', exact: true }),
  ).toHaveCount(0);
  await page.keyboard.press('Escape');
  await index
    .row(title)
    .getByRole('link', { name: 'Tag: Design', exact: true })
    .press('Enter');
  await expect(page).toHaveURL(/\/relation-tags\/\d+$/);
  await index.goto();
  await index.view(title);
  await expect(
    detailPage.value('Tags').locator('.astryx-token:visible'),
  ).not.toHaveCount(0);
  await expect(detailPage.value('Author').locator('.astryx-token')).toHaveCount(
    0,
  );
  await expect(
    detailPage
      .value('Author')
      .getByRole('link', { name: 'Editor', exact: true }),
  ).toHaveAttribute('href', /\/relation-users\/\d+$/);
  await page.screenshot({
    path: test.info().outputPath('relation-tokens-desktop.png'),
  });
  await page.setViewportSize({ width: 390, height: 844 });
  await new AppShell(page).mode('Dark');
  await detailPage
    .value('Tags')
    .getByRole('button', { name: /^Show \d+ more items$/ })
    .press('Enter');
  await expect(
    page.getByRole('dialog').locator('.astryx-token').first(),
  ).toBeVisible();
  expect(
    await page.evaluate(
      () => document.documentElement.scrollWidth <= innerWidth,
    ),
  ).toBe(true);
  await page.screenshot({
    path: test.info().outputPath('relation-tokens-compact-dark.png'),
  });
});

test('multipart replacement and an empty relation are persisted together', async ({
  page,
  formPage,
}) => {
  const index = new ResourceIndexPage(page, path);
  await index.goto();
  await index.action('Edit', title);
  await formPage.openTab('Tags and file');
  await expect(formPage.fileField('Document')).toContainText('relation.txt');
  await formPage.clearTokens('Tags');
  await formPage.chooseFile('Document', {
    name: 'Related upload.txt',
    mimeType: 'text/plain',
    buffer: Buffer.from('Related upload example.'),
  });
  const sent = page.waitForRequest(
    (r) => r.method() === 'POST' && r.url().includes(path),
  );
  await formPage.save();
  expect((await sent).headers()['content-type']).toContain(
    'multipart/form-data',
  );
  await expect(
    page.getByRole('region', { name: 'Notifications' }),
  ).toContainText('Saved');
  await page.reload();
  await formPage.openTab('Tags and file');
  await expect(
    formPage.tokenizer('Tags').getByRole('button', { name: /^Remove / }),
  ).toHaveCount(0);
  await expect(formPage.fileField('Document').getByRole('link')).toHaveCount(1);
});

test.describe('touch', () => {
  test.use({
    viewport: { width: 390, height: 844 },
    isMobile: true,
    hasTouch: true,
  });
  test('compact Light and Dark keep tokens usable without horizontal overflow', async ({
    page,
    formPage,
  }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto(path + '/create');
    await formPage.fillTitle('A Compact relation');
    await formPage.openTab('Tags and file');
    const warnings: string[] = [];
    page.on('console', (message) => {
      if (message.type() === 'warning') warnings.push(message.text());
    });
    await formPage.addRelatedToken('Tags', 'Design');
    await formPage.openTokenSheet('Tags');
    await formPage.searchTokenSheet('Tags', 'Research');
    await formPage
      .tokenSheet('Tags')
      .getByRole('checkbox', { name: 'Research', exact: true })
      .check();
    await formPage.discardTokenSheet('Tags');
    await expect(formPage.tokenizer('Tags')).not.toContainText('Research');
    await formPage.addRelatedToken('Tags', 'Engineering');
    await formPage.removeToken('Tags', 'Design');
    await expect(formPage.tokenizer('Tags')).toContainText('Engineering');
    expect(warnings).toEqual([]);
    expect(
      await page.evaluate(
        () => document.documentElement.scrollWidth <= window.innerWidth,
      ),
    ).toBe(true);
    await new AppShell(page).mode('Dark');
    await expect(formPage.tokenizer('Tags')).toContainText('Engineering');
    expect(warnings).toEqual([]);
    await formPage.save();
    await expect(page).toHaveURL(/\/relation-posts\/\d+\/edit$/);
  });
});

for (const hasTouch of [false, true]) {
  test.describe(hasTouch ? 'touch persistence' : 'desktop persistence', () => {
    test.use(
      hasTouch
        ? { viewport: { width: 390, height: 844 }, hasTouch, isMobile: true }
        : { hasTouch },
    );
    test('saved tags survive reopening and a discarded edit', async ({
      page,
      formPage,
    }) => {
      const index = new ResourceIndexPage(page, path);
      const panel = new ResourcePanel(page);
      const field = formPage.tokenizer('Tags');
      const open = async () => {
        await index.action('Edit in panel', 'D Single tag');
        await formPage.openTab('Tags and file');
      };
      const expectSaved = async () => {
        await expect(field).toContainText('Design');
        await expect(field).toContainText('Engineering');
        await expect(field).not.toContainText('Research');
      };
      await index.goto();
      await open();
      await expect(field).toContainText('Design');
      await expect(field).not.toContainText('Engineering');
      await formPage.addRelatedToken('Tags', 'Engineering');
      await panel.saveButton.click();
      await expect(panel.root).toBeHidden();
      await page.reload();
      await open();
      await expectSaved();
      if (hasTouch) {
        await formPage.openTokenSheet('Tags');
        await formPage.searchTokenSheet('Tags', 'Research');
        await formPage
          .tokenSheet('Tags')
          .getByRole('checkbox', { name: 'Research', exact: true })
          .check();
        await formPage.discardTokenSheet('Tags');
      }
      await formPage.addRelatedToken('Tags', 'Research');
      await expect(field).toContainText('Research');
      await panel.close();
      await panel.discard();
      await expect(panel.root).toBeHidden();
      await page.reload();
      await open();
      await expectSaved();
    });
  });
}
