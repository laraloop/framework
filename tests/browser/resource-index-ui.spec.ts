import { test, expect } from './fixtures';
import { ActionDialog } from './pages/ActionDialog';
import { AppShell } from './pages/AppShell';
import { TableViewOptions } from './pages/TableViewOptions';

test.use({ seeder: 'ResourceActionsSeeder' });

test('Index keeps primary, overflow and view settings usable in all four responsive states', async ({
  page,
  indexPage,
}) => {
  await page.setViewportSize({ width: 1280, height: 800 });
  const expectControlsAboveTable = async () => {
    await expect
      .poll(async () => {
        const header = (await page.locator('thead').boundingBox())!;
        const toolbar = (await indexPage.toolbar.boundingBox())!;
        const search = (await indexPage.searchField.isVisible())
          ? await indexPage.searchField.boundingBox()
          : null;
        return (
          header.y -
          Math.max(
            toolbar.y + toolbar.height,
            search ? search.y + search.height : 0,
          )
        );
      })
      .toBeGreaterThanOrEqual(0);
  };
  const view = new TableViewOptions(page);
  await view.open();
  await view.visible('Status', false);
  await view.close();
  // Presentation fixture stresses the real layout without adding demo commands to the host.
  await page.route('**/admin/posts?**', async (route) => {
    const response = await route.fetch();
    const data = await response.json();
    data.props.resource.label = 'Posts '.repeat(40);
    const secondary = data.props.actions.header.find(
      (action: { key: string }) => action.key === 'open-host',
    );
    data.props.actions.header.push(
      ...Array.from({ length: 8 }, (_, i) => ({
        ...secondary,
        key: `example-${i}`,
        label: `Example command ${i}`,
      })),
    );
    await route.fulfill({ response, json: data });
  });
  await indexPage.addFilter('Action post');
  await expect(indexPage.rows).toHaveCount(25);
  for (const width of [1280, 1024, 390, 320]) {
    await page.setViewportSize({ width, height: 844 });
    const primary = indexPage.headerActions.getByRole('link', {
      name: 'Create',
      exact: true,
    });
    await expect(primary).toBeVisible();
    const scope = indexPage.headerActions;
    const more = scope.getByRole('button', { name: 'Actions', exact: true });
    await expect(more).toBeVisible();
    await expect
      .poll(async () => {
        const box = (await primary.boundingBox())!;
        const overflow = (await more.boundingBox())!;
        const title = (await page
          .getByRole('heading', { level: 1 })
          .boundingBox())!;
        return (
          box.x >= title.x + title.width &&
          box.x + box.width <= width &&
          overflow.x >= 0 &&
          overflow.x + overflow.width <= width
        );
      })
      .toBe(true);
    await expectControlsAboveTable();
    await indexPage.toggleFilters();
    await expect(indexPage.search).toBeHidden();
    await expectControlsAboveTable();
    await indexPage.toggleFilters();
    await expect(indexPage.searchField).toBeVisible();
    await more.press('Enter');
    await expect(page.getByRole('menuitem').first()).toBeFocused();
    await page.getByRole('menu').press('Escape');
    await expect(more).toBeFocused();
    await indexPage.select('Action post 01');
    await expect(indexPage.search).toBeHidden();
    await expectControlsAboveTable();
    await expect(
      page.getByRole('button', { name: 'View options', exact: true }),
    ).toHaveCount(0);
    await expect(primary).toBeVisible();
    await expect(
      indexPage.toolbar.getByRole('button', {
        name: 'Advanced search',
        exact: true,
      }),
    ).toHaveCount(0);
    for (const command of [indexPage.selectAll, indexPage.unselectAll]) {
      await expect(command).toBeVisible();
      const box = (await command.boundingBox())!;
      expect(box.x).toBeGreaterThanOrEqual(0);
      expect(box.x + box.width).toBeLessThanOrEqual(width);
    }
    await indexPage.clearSelection();
    await expect(indexPage.searchField).toBeVisible();
    await expectControlsAboveTable();
    await expect(
      page.getByRole('columnheader', { name: 'Status', exact: true }),
    ).toHaveCount(0);
  }
  await page.unrouteAll({ behavior: 'wait' });
});

test('manual selection stays within the confirmed search across pages, sort and size', async ({
  page,
  indexPage,
}) => {
  await indexPage.addFilter('Action post');
  await expect(indexPage.rows).toHaveCount(25);
  const filtered = page.url();
  await indexPage.select('Action post 01');
  await indexPage.select('Action post 03');
  await expect(indexPage.search).toHaveCount(0);
  await indexPage.next();
  await expect(indexPage.rows).toHaveCount(6);
  const header = page.getByRole('checkbox', {
    name: 'Select all rows',
    exact: true,
  });
  await header.check();
  await expect(indexPage.selectionSummary).toHaveText('8 selected');
  await header.uncheck();
  await expect(indexPage.selectionSummary).toHaveText('2 selected');
  await indexPage.select('Action post 30');
  await page.getByRole('button', { name: 'Title' }).click();
  await expect(indexPage.selectionSummary).toHaveText('3 selected');
  await indexPage.setPageSize(50);
  await expect(indexPage.rows).toHaveCount(31);
  for (const title of ['Action post 01', 'Action post 03', 'Action post 30'])
    await expect(indexPage.row(title).getByRole('checkbox')).toBeChecked();
  const submitted = page.waitForRequest(
    (request) =>
      request.method() === 'POST' &&
      request.url().includes('/_actions/feature-selected'),
  );
  await indexPage.bulkAction('Feature selected');
  const payload = (await submitted).postDataJSON();
  expect(payload.target.selection.ids).toHaveLength(3);
  expect(payload.origin.query.selection).toBeUndefined();
  await expect(indexPage.searchField).toBeVisible();
  for (const title of ['Action post 01', 'Action post 03', 'Action post 30'])
    await expect(
      indexPage.row(title).getByRole('cell', { name: 'Yes', exact: true }),
    ).toBeVisible();
  await expect(
    indexPage
      .row('Action post 04')
      .getByRole('cell', { name: 'No', exact: true }),
  ).toBeVisible();
  await indexPage.select('Action post 01');
  // Native history remounts the page; no remembered selection is introduced.
  await page.goBack();
  await expect(indexPage.selectionSummary).toHaveCount(0);
  await expect(indexPage.simpleSearch).toBeVisible();
  await indexPage.addFilter('Status');
  await indexPage.selectValue('Published');
  await expect(indexPage.rows).toHaveCount(2);
  await indexPage.select('Action post 02');
  await page.goBack();
  await expect(indexPage.rows).not.toHaveCount(2);
  await expect(indexPage.selectionSummary).toHaveCount(0);
  await expect(
    indexPage.row('Action post 02').getByRole('checkbox'),
  ).not.toBeChecked();
  await page.goForward();
  await expect(indexPage.rows).toHaveCount(2);
  await expect(indexPage.selectionSummary).toHaveCount(0);
  await indexPage.select('Action post 02');
  await indexPage.navigate('Extended posts');
  await expect(page).toHaveURL('/admin/extended-posts');
  await expect(indexPage.selectionSummary).toHaveCount(0);
  await indexPage.navigate('Posts');
  await expect(indexPage.selectionSummary).toHaveCount(0);
  expect(new URL(filtered).searchParams.has('selection')).toBe(false);
});

test('global selection filters the dataset, retains exclusions across pages and submits only exclusions', async ({
  page,
  indexPage,
}) => {
  await indexPage.addFilter('Action post');
  await indexPage.addFilter('Status');
  await indexPage.selectValue('Draft');
  await expect(indexPage.rows).toHaveCount(25);
  await indexPage.select('Action post 01');
  await indexPage.selectAllResults();
  await expect(indexPage.selectAll).toHaveCount(0);
  await expect(indexPage.selectionSummary).toHaveText(
    'All selected · 0 excluded',
  );
  await indexPage.select('Action post 01', false);
  await expect(indexPage.selectAll).toHaveCount(0);
  await expect(indexPage.selectionSummary).toHaveText(
    'All selected · 1 excluded',
  );
  const header = page.getByRole('checkbox', {
    name: 'Select all rows',
    exact: true,
  });
  await header.check();
  await header.uncheck();
  await expect(indexPage.selectionSummary).toHaveText(
    'All selected · 25 excluded',
  );
  await indexPage.next();
  await expect(indexPage.rows).toHaveCount(4);
  await expect(header).toBeChecked();
  await header.uncheck();
  await expect(indexPage.selectionSummary).toHaveText(
    'All selected · 29 excluded',
  );
  await expect(indexPage.unselectAll).toBeEnabled();
  await indexPage.clearSelection();
  await header.check();
  await indexPage.selectAllResults();
  await expect(indexPage.selectionSummary).toHaveText(
    'All selected · 0 excluded',
  );
  await page
    .getByRole('button', { name: 'Go to previous page', exact: true })
    .click();
  await expect(indexPage.rows).toHaveCount(25);
  await expect(header).toBeChecked();
  await indexPage.select('Action post 01', false);
  await indexPage.setPageSize(50);
  await expect(indexPage.rows).toHaveCount(29);
  await expect(
    indexPage.row('Action post 01').getByRole('checkbox'),
  ).not.toBeChecked();
  await page.setViewportSize({ width: 390, height: 844 });
  await expect(
    indexPage.toolbar.getByRole('button', {
      name: 'Bulk actions',
      exact: true,
    }),
  ).toBeVisible();
  const submitted = page.waitForRequest(
    (request) =>
      request.method() === 'POST' &&
      request.url().includes('/_actions/feature-selected'),
  );
  await indexPage.bulkAction('Feature selected');
  const payload = (await submitted).postDataJSON();
  expect(payload.target.selection).toEqual({
    mode: 'all',
    excluded: [expect.any(String)],
  });
  expect(payload.origin.query.selection).toBeUndefined();
  expect(JSON.parse(payload.origin.query.filters)).toHaveLength(2);
  await expect(indexPage.searchField).toBeVisible();
  expect(new URL(page.url()).searchParams.has('selection')).toBe(false);
  await page.setViewportSize({ width: 1280, height: 800 });
  await indexPage.removeFilter('Status: is');
  await expect(indexPage.rows).toHaveCount(31);
  for (const title of ['Action post 01', 'Action post 02', 'Action post 29'])
    await expect(
      indexPage.row(title).getByRole('cell', { name: 'No', exact: true }),
    ).toBeVisible();
  await expect(await indexPage.column('Featured')).toHaveText(
    Array.from({ length: 31 }, (_, index) =>
      [0, 1, 28].includes(index) ? 'No' : 'Yes',
    ),
  );
  await indexPage.select('Action post 03');
  await indexPage.selectAllResults();
  await page.goBack();
  await expect(indexPage.selectionSummary).toHaveCount(0);
  await expect(indexPage.simpleSearch).toBeVisible();
});

test('deselecting all loaded results closes bulk mode with page size 100', async ({
  page,
  indexPage,
}) => {
  await indexPage.addFilter('Action post');
  await indexPage.setPageSize(100);
  await expect(indexPage.rows).toHaveCount(31);
  const header = page.getByRole('checkbox', {
    name: 'Select all rows',
    exact: true,
  });
  await header.check();
  await expect(indexPage.selectionSummary).toHaveText('31 selected');
  await header.uncheck();
  await expect(indexPage.selectionSummary).toHaveCount(0);
  await expect(indexPage.searchField).toBeVisible();
  await header.check();
  await indexPage.selectAllResults();
  await expect(indexPage.selectionSummary).toHaveText(
    'All selected · 0 excluded',
  );
  await header.uncheck();
  await expect(indexPage.selectionSummary).toHaveCount(0);
  await expect(indexPage.searchField).toBeVisible();
  await expect(
    indexPage.rows.getByRole('checkbox').and(page.locator(':checked')),
  ).toHaveCount(0);
  // The last individual exclusion is equally conclusive when every result is loaded.
  await page.goto('/admin/posts?per_page=100');
  await indexPage.addFilter('Action post 01');
  await expect(indexPage.rows).toHaveCount(1);
  await header.check();
  await indexPage.selectAllResults();
  await indexPage.select('Action post 01', false);
  await expect(indexPage.selectionSummary).toHaveCount(0);
  await expect(indexPage.searchField).toBeVisible();
});

test('denial banners stay separate from the single-row toolbar and restored search', async ({
  page,
  indexPage,
}) => {
  const dialog = new ActionDialog(page);
  const shell = new AppShell(page);
  for (const { width, mode, open } of [
    { width: 1280, mode: 'Light' as const, open: true },
    { width: 390, mode: 'Dark' as const, open: false },
  ]) {
    await page.setViewportSize({ width: 1280, height: 844 });
    await indexPage.goto();
    await shell.mode(mode);
    await page.setViewportSize({ width, height: 844 });
    if (open) await indexPage.toggleFilters();
    await indexPage.select('Action post 03');
    await indexPage.bulkAction('Publish all selected');
    await dialog.submit('Publish all selected');
    await expect(dialog.surface).toHaveCount(0);
    const banner = page
      .locator('.astryx-banner-frame')
      .filter({ hasText: 'Not allowed' });
    await expect(banner).toBeVisible();
    const expectSeparation = async () => {
      await expect
        .poll(async () => {
          const bottom = (await banner.boundingBox())!;
          const top = await indexPage.toolbar.evaluate(
            (el) =>
              (el.getAttribute('role') === 'toolbar'
                ? el.parentElement!
                : el
              ).getBoundingClientRect().top,
          );
          return top - bottom.y - bottom.height;
        })
        .toBeGreaterThanOrEqual(0);
    };
    await expectSeparation();
    const boxes = await Promise.all(
      [
        indexPage.selectionSummary,
        indexPage.selectAll,
        indexPage.unselectAll,
      ].map((control) => control.boundingBox()),
    );
    for (const box of boxes) {
      expect(box!.x).toBeGreaterThanOrEqual(0);
      expect(box!.x + box!.width).toBeLessThanOrEqual(width);
      expect(
        Math.abs(
          box!.y + box!.height / 2 - (boxes[2]!.y + boxes[2]!.height / 2),
        ),
      ).toBeLessThanOrEqual(1);
    }
    await indexPage.unselectAll.hover();
    await expect(
      page.getByRole('tooltip', { name: 'Clear selection', exact: true }),
    ).toBeVisible();
    await page.screenshot({
      path: test.info().outputPath(`selection-banner-${width}.png`),
      fullPage: true,
    });
    await indexPage.unselectAll.press('Enter');
    await expect(indexPage.selectionSummary).toHaveCount(0);
    await expect(banner).toBeVisible();
    await expectSeparation();
    const toggle = indexPage.toolbar.getByRole('button', {
      name: 'Advanced search',
      exact: true,
    });
    await expect(toggle).toHaveAttribute('aria-pressed', String(open));
    if (open) await expect(indexPage.searchField).toBeVisible();
    else await expect(indexPage.search).toHaveCount(0);
    await toggle.press('Enter');
    await expect(toggle).toBeFocused();
    await expectSeparation();
    await page.screenshot({
      path: test.info().outputPath(`selection-cleared-${width}.png`),
      fullPage: true,
    });
  }
});
