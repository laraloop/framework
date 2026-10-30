import type { Request } from '@playwright/test';
import { expectFooterAtEnd } from './pages/dialogFooter';
import { test, expect } from './fixtures';
import { ResourceIndexPage } from './pages/ResourceIndexPage';
import { ResourceRelationPage } from './pages/ResourceRelationPage';

test.use({ seeder: 'RelatedTablesSeeder' });
const posts = '/admin/detail-dialog-posts';
const parent = `${posts}/Related%20review%20A`;

test('View preserves the mounted list, criteria, selection and scroll without writes or reloads', async ({
  page,
  dialogDetail,
  detailPage,
}) => {
  const index = new ResourceIndexPage(page, posts);
  const filters = JSON.stringify([
    {
      field: 'status',
      operator: 'is',
      value: { type: 'custom', value: JSON.stringify('published') },
    },
  ]);
  await page.goto(
    `${posts}?${new URLSearchParams({ filters, sort: 'title', page: '2', per_page: '10' })}`,
  );
  const title = await index.rows.last().getByRole('cell').nth(1).innerText();
  await index.select(title);
  const trigger = index
    .row(title)
    .getByRole('button', { name: 'View', exact: true });
  await trigger.scrollIntoViewIfNeeded();
  const position = await index.content.evaluateAll((nodes) =>
    nodes.map((node) => node.scrollTop),
  );
  const origin = page.url();
  const table = await page.locator('table').elementHandle();
  let writes = 0;
  let reloads = 0;
  page.on('request', (request) => {
    if (['POST', 'PATCH', 'DELETE'].includes(request.method())) writes++;
    if (request.url() === origin && request.headers()['x-inertia']) reloads++;
  });
  await trigger.press('Enter');
  await expect(dialogDetail.root).toHaveAccessibleName(
    `Detail dialog posts · #${title}`,
  );
  await expect(
    dialogDetail.root.getByRole('heading', { name: 'Publication', level: 3 }),
  ).toBeVisible();
  await expect(
    dialogDetail.root.getByText('Published', { exact: true }),
  ).toBeVisible();
  await expect(dialogDetail.root.getByRole('navigation')).toHaveCount(0);
  await expectFooterAtEnd(dialogDetail.root);
  await expect(
    dialogDetail.root.getByRole('button', { name: 'Edit', exact: true }),
  ).toHaveCount(0);
  await dialogDetail.closeButton.press('Escape');
  await expect(dialogDetail.root).toHaveCount(0);
  // Reuse the Action owner fallback when the native Dialog unmounts.
  await expect(
    page.getByRole('heading', { name: 'Detail dialog posts', exact: true }),
  ).toBeFocused();
  expect(await table!.evaluate((node) => node.isConnected)).toBe(true);
  expect(
    await index.content.evaluateAll((nodes) =>
      nodes.map((node) => node.scrollTop),
    ),
  ).toEqual(position);
  expect(page.url()).toBe(origin);
  await expect(index.row(title).getByRole('checkbox')).toBeChecked();
  expect(writes).toBe(0);
  expect(reloads).toBe(0);
  await index.rowAction(title, 'View');
  await dialogDetail.fullPage();
  await expect(dialogDetail.root).toHaveCount(0);
  await expect(detailPage.value('Title')).toHaveText(title);
  await expect(
    page.getByRole('navigation', { name: 'Record navigation' }),
  ).toBeVisible();
  await expect(
    page.getByRole('group', { name: 'Page actions', exact: true }),
  ).toBeVisible();
  await page.goto('/admin/posts');
  await new ResourceIndexPage(page).view('Foundation post 01');
  await expect(dialogDetail.root).toHaveCount(0);
  await expect(detailPage.value('Title')).toHaveText('Foundation post 01');
});

test('Related comments and trashed notes use the same Dialog and keep the parent route', async ({
  page,
  dialogDetail,
  detailPage,
}) => {
  const relation = new ResourceRelationPage(page);
  await page.goto(parent + '/comments?sort=body&page=2&per_page=10');
  const title = await relation.rows
    .first()
    .getByRole('cell')
    .nth(1)
    .innerText();
  await relation.select(title);
  const origin = page.url();
  await relation.rowAction(title, 'View');
  await expect(
    dialogDetail.root.getByText(title, { exact: true }),
  ).toBeVisible();
  const url = await dialogDetail.fullPageLink.getAttribute('href');
  expect(url).toContain(parent + '/comments/related-a-');
  await dialogDetail.close();
  expect(page.url()).toBe(origin);
  await expect(relation.row(title).getByRole('checkbox')).toBeChecked();
  await relation.rowAction(title, 'View');
  await dialogDetail.fullPage();
  await expect(detailPage.value('Comment')).toHaveText(title);
  await page.goto(parent + '/comments');
  await detailPage.relation('Notes');
  const notes = page.url().split('?')[0];
  const filters = JSON.stringify([
    {
      field: 'trashed',
      operator: 'is',
      value: { type: 'enum', value: 'trashed' },
    },
  ]);
  await page.goto(
    `${notes}?${new URLSearchParams({ filters, sort: 'title', per_page: '10', page: '1' })}`,
  );
  await relation.rowAction('A Related note 02', 'View');
  await expect(
    dialogDetail.root.getByText('A Related note 02', { exact: true }),
  ).toBeVisible();
  await expect(
    dialogDetail.root.getByRole('button', { name: 'Restore', exact: true }),
  ).toHaveCount(0);
  await dialogDetail.fullPage();
  expect(page.url()).toContain(parent + '/notes/');
  await page
    .getByRole('group', { name: 'Page actions', exact: true })
    .getByRole('button', { name: 'Actions', exact: true })
    .click();
  await expect(
    page.getByRole('menuitem', { name: 'Restore', exact: true }),
  ).toBeVisible();
});

test('closing a pending read cannot replace the next record', async ({
  page,
  dialogDetail,
}) => {
  const index = new ResourceIndexPage(page, posts);
  await index.goto();
  let release!: () => void;
  const gate = new Promise<void>((resolve) => {
    release = resolve;
  });
  let received!: () => void;
  const started = new Promise<void>((resolve) => {
    received = resolve;
  });
  let completed!: () => void;
  const delivered = new Promise<void>((resolve) => {
    completed = resolve;
  });
  let settleRead!: () => void;
  const finished = new Promise<void>((resolve) => {
    settleRead = resolve;
  });
  const onSettled = (request: Request) => {
    if (request.url().endsWith('/detail-dialog-posts/Foundation%20post%2001'))
      settleRead();
  };
  // Observe the actual browser request, including an abort on close, before releasing it.
  page.on('requestfinished', onSettled);
  page.on('requestfailed', onSettled);
  await page.route(
    '**/detail-dialog-posts/Foundation%20post%2001',
    async (route) => {
      const response = await route.fetch();
      received();
      await gate;
      await route
        .fulfill({ response })
        .catch(() => {})
        .finally(completed);
    },
  );
  await index.rowAction('Foundation post 01', 'View');
  await started;
  await expect(dialogDetail.fullPageLink).toHaveCount(0);
  await dialogDetail.close();
  await index.rowAction('Foundation post 02', 'View');
  await expect(dialogDetail.root).toHaveAccessibleName(
    'Detail dialog posts · #Foundation post 02',
  );
  release();
  await delivered;
  await finished;
  page.off('requestfinished', onSettled);
  page.off('requestfailed', onSettled);
  await expect(dialogDetail.root).toHaveAccessibleName(
    'Detail dialog posts · #Foundation post 02',
  );
  await expect(
    dialogDetail.root.getByText('Foundation post 01', { exact: true }),
  ).toHaveCount(0);
  await dialogDetail.close();
});

test('failed, non-JSON and expired reads stay local with Close and no technical details', async ({
  page,
  dialogDetail,
}) => {
  const index = new ResourceIndexPage(page, posts);
  await index.goto();
  const target = '**/detail-dialog-posts/Foundation%20post%2001';
  for (const status of [500, 200, 419]) {
    await page.route(target, (route) =>
      route.fulfill({
        status,
        contentType: status === 200 ? 'text/html' : 'application/json',
        body:
          status === 200
            ? '<h1>Login</h1>'
            : JSON.stringify({ message: 'Private technical exception' }),
      }),
    );
    await index.rowAction('Foundation post 01', 'View');
    if (status === 419)
      await expect(
        dialogDetail.root.getByRole('link', {
          name: 'Sign in again',
          exact: true,
        }),
      ).toHaveAttribute('href', /^\/admin\/detail-dialog-posts(?:\?|$)/);
    else
      await expect(
        dialogDetail.root.getByText('Unable to load this detail.', {
          exact: true,
        }),
      ).toBeVisible();
    await expect(dialogDetail.fullPageLink).toHaveCount(0);
    await expect(
      dialogDetail.root.getByText('Private technical exception'),
    ).toHaveCount(0);
    await dialogDetail.close();
    await page.unroute(target);
  }
});

test('mobile Grid and longer content scroll natively, keyboard and backdrop close the Dialog', async ({
  page,
  dialogDetail,
}) => {
  await page.setViewportSize({ width: 390, height: 480 });
  const index = new ResourceIndexPage(page, posts);
  await index.goto();
  await index.rowAction('Foundation post 02', 'View');
  await expect(dialogDetail.root).toHaveAccessibleName(
    'Detail dialog posts · #Foundation post 02',
  );
  const content = dialogDetail.root.getByRole('heading', {
    name: 'Content',
    exact: true,
  });
  const publication = dialogDetail.root.getByRole('heading', {
    name: 'Publication',
    exact: true,
  });
  const a = await content.boundingBox();
  const b = await publication.boundingBox();
  expect(b!.y).toBeGreaterThan(a!.y);
  await expect
    .poll(async () =>
      Math.abs(
        (await content.boundingBox())!.x - (await publication.boundingBox())!.x,
      ),
    )
    .toBeLessThan(2);
  await dialogDetail.root.hover();
  await page.mouse.wheel(0, 700);
  await expect(dialogDetail.fullPageLink).toBeInViewport();
  await expect(dialogDetail.closeButton).toBeInViewport();
  await dialogDetail.closeButton.focus();
  await page.keyboard.press('Tab');
  await expect(dialogDetail.fullPageLink).toBeFocused();
  await page.keyboard.press('Escape');
  await expect(dialogDetail.root).toHaveCount(0);
  await index.rowAction('Foundation post 02', 'View');
  await page.mouse.click(3, 3);
  await expect(dialogDetail.root).toHaveCount(0);
});
