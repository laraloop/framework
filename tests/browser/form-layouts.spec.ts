import { test, expect } from './fixtures';
import { AppShell } from './pages/AppShell';

test.use({ seeder: 'DetailRelationsSeeder' });
const create = '/admin/related-posts/create';

test('structured Create/Edit keeps both tabs, flat values and the title route key', async ({
  page,
  formPage,
  detailPage,
}) => {
  await page.goto(create);
  await expect(formPage.title).toHaveJSProperty('tagName', 'TEXTAREA');
  await expect(
    page.getByText('The public title of this post.', { exact: true }),
  ).toBeVisible();
  await formPage.showLabelTooltip('Title');
  await expect(page.getByRole('tooltip')).toHaveText(
    'Changing the title also changes the record URL.',
  );
  let writes = 0;
  page.on('request', (request) => {
    if (
      ['POST', 'PATCH'].includes(request.method()) &&
      request.url().includes('/admin/related-posts')
    )
      writes++;
  });
  const help = formPage.surface.getByRole('button', {
    name: 'About Title',
    exact: true,
  });
  await expect(help).toBeFocused();
  await help.press('Escape');
  await expect(page.getByRole('tooltip')).toBeHidden();
  await help.press('Enter');
  await expect(page.getByRole('tooltip')).toHaveText(
    'Changing the title also changes the record URL.',
  );
  expect(writes).toBe(0);
  await help.press('Escape');
  await formPage.fillTitle('Structured browser post');
  await formPage.openTab('Publication');
  await formPage.selectStatus('Published');
  await formPage.setDate('2026-10-27');
  await formPage.setFeatured(true);
  await formPage.openTab('Content');
  await expect(formPage.title).toHaveValue('Structured browser post');
  await formPage.save();
  await expect(page).toHaveURL(
    '/admin/related-posts/Structured%20browser%20post/edit',
  );
  await page.reload();
  await expect(formPage.title).toHaveValue('Structured browser post');
  await formPage.openTab('Publication');
  await expect(formPage.status).toHaveText('Published');
  await expect(formPage.date).toHaveValue('2026-10-27');
  await expect(formPage.featured).toBeChecked();
  await formPage.clearDate();
  await formPage.setFeatured(false);
  await formPage.openTab('Content');
  await formPage.fillTitle('Renamed structured post');
  await formPage.save();
  await expect(page).toHaveURL(
    '/admin/related-posts/Renamed%20structured%20post/edit',
  );
  await page.reload();
  await formPage.openTab('Publication');
  await expect(formPage.date).toHaveValue('');
  await expect(formPage.featured).not.toBeChecked();
  await formPage.view();
  await expect(detailPage.value('Title')).toHaveText('Renamed structured post');
  await expect(detailPage.value('Featured')).toHaveText('No');
  await expect(detailPage.value('Published on')).toHaveText('—');
  expect(writes).toBe(2);
});

test('failed submissions reveal errors while keyboard tabs stay local and mounted', async ({
  page,
  formPage,
}) => {
  // Remove the host model's default only in the initial DTO to exercise two server errors.
  // Both submissions and Laravel validation remain real.
  await page.route('**/admin/related-posts/create', async (route) => {
    const response = await route.fetch();
    if (!route.request().headers()['x-inertia'])
      return route.fulfill({ response });
    const data = await response.json();
    data.props.form.values.status = null;
    await route.fulfill({ response, json: data });
  });
  await page.goto('/admin/related-posts');
  await page.getByRole('link', { name: 'Create', exact: true }).click();
  await formPage.openTab('Publication');
  await formPage.save();
  await expect(formPage.tab('Content')).toHaveAttribute(
    'aria-selected',
    'true',
  );
  await expect(formPage.title).toBeFocused();
  await expect(formPage.tab('Publication')).toHaveAccessibleName(
    'Publication: Contains errors',
  );
  const requests: string[] = [];
  page.on('request', (request) => {
    if (['xhr', 'fetch'].includes(request.resourceType()))
      requests.push(request.url());
  });
  const url = page.url();
  await formPage.tab('Content').focus();
  await formPage.tab('Content').press('ArrowRight');
  await expect(formPage.tab('Publication')).toBeFocused();
  await formPage.tab('Publication').press('Enter');
  await expect(formPage.tab('Publication')).toHaveAttribute(
    'aria-selected',
    'true',
  );
  await expect(
    page.getByText('The Status field is required.', { exact: true }).first(),
  ).toBeVisible();
  await expect(page.locator('textarea')).toBeAttached();
  await expect(formPage.title).toBeHidden();
  await formPage.tab('Publication').press('Tab');
  const statusHelp = formPage.surface.getByRole('button', {
    name: 'About Status',
    exact: true,
  });
  await expect(statusHelp).toBeFocused();
  await statusHelp.press('Tab');
  await expect(formPage.status).toBeFocused();
  expect(requests).toEqual([]);
  expect(page.url()).toBe(url);
  await formPage.save();
  await expect(formPage.title).toBeFocused();
  await formPage.fillTitle('Errors corrected');
  await formPage.save();
  await expect(formPage.tab('Publication')).toHaveAttribute(
    'aria-selected',
    'true',
  );
  await expect(formPage.status).toBeFocused();
  await page.screenshot({
    path: test.info().outputPath('form-followup-grid-error.png'),
    fullPage: true,
    animations: 'disabled',
  });
  await formPage.selectStatus('Draft');
  await formPage.openTab('Content');
  await expect(formPage.title).toHaveValue('Errors corrected');
  await formPage.save();
  await expect(page).toHaveURL('/admin/related-posts/Errors%20corrected/edit');
  await expect(formPage.tab('Content')).toHaveAttribute(
    'aria-selected',
    'true',
  );
  await expect(formPage.tab('Publication')).toHaveAccessibleName('Publication');
});

test('native Form layouts and Section Grid fit desktop/mobile in Light and Dark', async ({
  page,
  formPage,
}) => {
  const shell = new AppShell(page);
  await page.setViewportSize({ width: 1280, height: 900 });
  await page.goto('/admin/posts/create');
  expect((await formPage.title.boundingBox())!.width).toBeLessThanOrEqual(720);
  await expect(formPage.featured).toBeVisible();
  await expect(formPage.cards).toHaveCount(0);
  await expect(formPage.surface.locator('.astryx-form-layout')).toHaveCount(1);
  await page.goto(create);
  await shell.mode('Light');
  await expect(formPage.title).toBeVisible();
  await expect(formPage.cards.locator('.astryx-card')).toHaveCount(0);
  await expect(formPage.surface.locator('.astryx-section')).toHaveCount(3);
  await expect(
    formPage.surface.locator('.astryx-form-layout > .astryx-form-layout'),
  ).toHaveCount(1);
  const label = page.getByText('Title', { exact: true });
  expect((await label.boundingBox())!.x).toBeLessThan(
    (await formPage.title.boundingBox())!.x,
  );
  await page.screenshot({
    path: test.info().outputPath('form-content-desktop.png'),
    fullPage: true,
    animations: 'disabled',
  });
  await formPage.openTab('Publication');
  const publishing = page.getByRole('heading', {
    name: 'Publishing settings',
    exact: true,
  });
  const visibility = page.getByRole('heading', {
    name: 'Visibility',
    exact: true,
  });
  // Native Section treats its first sibling's top inset differently; no CSS equalization.
  expect((await visibility.boundingBox())!.x).toBeGreaterThan(
    (await publishing.boundingBox())!.x,
  );
  await expect(formPage.status).toBeVisible();
  await expect(formPage.date).toBeVisible();
  await expect(formPage.featured).toBeVisible();
  await expect(
    formPage.surface.locator('.astryx-grid > .astryx-field'),
  ).toHaveCount(2);
  await expect
    .poll(async () => {
      const status = (await formPage.status.boundingBox())!;
      const date = (await formPage.date.boundingBox())!;
      return Math.abs(status.y + status.height - date.y - date.height);
    })
    .toBeLessThan(1);
  await formPage.showLabelTooltip('Status');
  await expect(page.getByRole('tooltip')).toHaveText(
    'Draft posts remain unpublished.',
  );
  await formPage.showLabelTooltip('Published on');
  await expect(page.getByRole('tooltip')).toHaveText(
    'A date without a time zone.',
  );
  await page.screenshot({
    path: test.info().outputPath('form-publication-desktop.png'),
    fullPage: true,
    animations: 'disabled',
  });
  await page.setViewportSize({ width: 390, height: 844 });
  await expect
    .poll(
      async () =>
        (await visibility.boundingBox())!.y -
        (await publishing.boundingBox())!.y,
    )
    .toBeGreaterThan(50);
  expect(
    await page.evaluate(
      () => document.documentElement.scrollWidth <= innerWidth,
    ),
  ).toBe(true);
  await expect
    .poll(async () => {
      const dateBounds = (await formPage.date.boundingBox())!;
      return dateBounds.x + dateBounds.width;
    })
    .toBeLessThanOrEqual(374);
  await shell.mode('Dark');
  await page.screenshot({
    path: test.info().outputPath('form-publication-mobile-dark.png'),
    fullPage: true,
    animations: 'disabled',
  });
  await formPage.openTab('Content');
  await expect(formPage.title).toBeVisible();
  expect(
    await page.evaluate(
      () => document.documentElement.scrollWidth <= innerWidth,
    ),
  ).toBe(true);
  await page.screenshot({
    path: test.info().outputPath('form-content-mobile-dark.png'),
    fullPage: true,
    animations: 'disabled',
  });
  await shell.mode('Light');
  // Exercise native directions with the same server-defined fields and renderer contract.
  // The demo itself uses Grid to reflow these two controls on narrow screens.
  let direction: 'horizontal' | 'horizontal-labels' = 'horizontal';
  let variant: 'directions' | 'field-grid' | 'mixed' = 'directions';
  await page.route('**/admin/related-posts/create', async (route) => {
    const response = await route.fetch();
    if (!route.request().headers()['x-inertia'])
      return route.fulfill({ response });
    const data = await response.json();
    // Core TextInput and the local TextArea must both remain direct native Field children.
    const title =
      data.props.form.schema[0].schema[0].schema[0].schema[0].schema[0]
        .schema[0];
    title.type = 'text';
    const sections = data.props.form.schema[0].schema[1].schema[0].schema;
    const [status, date] = sections[0].schema[0].schema;
    const featured = sections[1].schema[0].schema[0];
    if (variant === 'field-grid') {
      data.props.form.schema = [
        {
          kind: 'grid',
          columns: { minWidth: 220, max: 2, repeat: 'fit' },
          align: 'end',
          schema: [title, status, date, featured],
        },
      ];
    } else if (variant === 'mixed') {
      data.props.form.schema = [
        title,
        {
          kind: 'grid',
          columns: { minWidth: 260, max: 3 },
          align: 'stretch',
          schema: [
            status,
            sections[1],
            {
              kind: 'form-layout',
              direction: 'vertical',
              schema: [
                {
                  kind: 'form-layout',
                  direction: 'horizontal',
                  schema: [date],
                },
              ],
            },
          ],
        },
      ];
    }
    if (variant !== 'directions')
      return route.fulfill({ response, json: data });
    const publication = data.props.form.schema[0].schema[1].schema[0].schema[0];
    publication.schema[0] = {
      kind: 'form-layout',
      direction: 'vertical',
      schema: [
        {
          kind: 'form-layout',
          direction,
          schema: publication.schema[0].schema,
        },
      ],
    };
    await route.fulfill({ response, json: data });
  });
  for (direction of ['horizontal', 'horizontal-labels'] as const) {
    await page.setViewportSize({ width: 1280, height: 900 });
    await page.goto('/admin/related-posts');
    await page.getByRole('link', { name: 'Create', exact: true }).click();
    await expect(formPage.title).toHaveJSProperty('tagName', 'INPUT');
    await formPage.fillTitle('Core text layout');
    expect(
      (await page.getByText('Title', { exact: true }).boundingBox())!.x,
    ).toBeLessThan((await formPage.title.boundingBox())!.x);
    await formPage.openTab('Publication');
    await expect(formPage.status).toBeVisible();
    await expect(formPage.date).toBeVisible();
    if (direction === 'horizontal') {
      expect((await formPage.date.boundingBox())!.x).toBeGreaterThan(
        (await formPage.status.boundingBox())!.x,
      );
    } else {
      await formPage.selectStatus('Published');
      await formPage.setDate('2026-10-27');
      await page.setViewportSize({ width: 390, height: 844 });
      await expect(formPage.date).toHaveValue('2026-10-27');
      await expect
        .poll(async () => {
          const date = (await formPage.date.boundingBox())!;
          return date.x + date.width;
        })
        .toBeLessThanOrEqual(390);
      await page.screenshot({
        path: test.info().outputPath('form-horizontal-labels-mobile.png'),
        fullPage: true,
        animations: 'disabled',
      });
      await formPage.openTab('Content');
      await expect(formPage.title).toHaveValue('Core text layout');
      expect(
        (await page.getByText('Title', { exact: true }).boundingBox())!.y,
      ).toBeLessThan((await formPage.title.boundingBox())!.y);
    }
  }
  for (variant of ['field-grid', 'mixed'] as const) {
    await page.setViewportSize({ width: 1280, height: 900 });
    await page.goto('/admin/related-posts');
    await page.getByRole('link', { name: 'Create', exact: true }).click();
    await expect(formPage.title).toBeVisible();
    if (variant === 'field-grid') {
      await expect(formPage.cards).toHaveCount(0);
      await expect(formPage.surface.locator('.astryx-form-layout')).toHaveCount(
        0,
      );
      await expect(
        formPage.surface.locator('.astryx-grid > .astryx-field'),
      ).toHaveCount(3);
    } else {
      await expect(formPage.cards).toHaveCount(0);
      await expect(formPage.cards.locator('.astryx-card')).toHaveCount(0);
      await expect(formPage.surface.locator('.astryx-section')).toHaveCount(1);
      await expect(
        formPage.surface.locator('.astryx-grid > .astryx-field'),
      ).toHaveCount(1);
    }
    await page.screenshot({
      path: test.info().outputPath(`form-${variant}-desktop.png`),
      fullPage: true,
      animations: 'disabled',
    });
    await page.setViewportSize({ width: 390, height: 844 });
    await shell.mode('Dark');
    await expect(formPage.featured).toBeVisible();
    expect(
      await page.evaluate(
        () => document.documentElement.scrollWidth <= innerWidth,
      ),
    ).toBe(true);
    await page.screenshot({
      path: test.info().outputPath(`form-${variant}-mobile-dark.png`),
      fullPage: true,
      animations: 'disabled',
    });
    await shell.mode('Light');
  }
});

test('explicit Card and maxWidth affect only the Form body', async ({
  page,
  formPage,
}) => {
  await page.setViewportSize({ width: 1600, height: 900 });
  await page.goto('/admin/posts/create');
  const plain = await formPage.surface.boundingBox();
  expect(plain!.width).toBeLessThanOrEqual(720);
  await page.goto('/admin/form-grid/1/edit');
  await expect(formPage.cards).toHaveCount(1);
  expect((await formPage.surface.boundingBox())!.width).toBeLessThanOrEqual(
    1120,
  );
  await page.goto('/admin/form-mixed/create');
  expect((await formPage.surface.boundingBox())!.width).toBeGreaterThan(1120);
  await expect(formPage.cards).toHaveCount(0);
  await page.goto('/admin/form-mixed/1/edit');
  await formPage.fillTitle('Shared title draft');
  await formPage.openTab('Publication');
  await expect(formPage.title).toBeVisible();
  await expect(formPage.title).toHaveValue('Shared title draft');
  await formPage.openTab('Content');
  await expect(formPage.title).toHaveValue('Shared title draft');
});
