import { test, expect } from './fixtures';
import { ActionDialog } from './pages/ActionDialog';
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
        const search = (await indexPage.search.isVisible())
          ? await indexPage.search.boundingBox()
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
  await expect(indexPage.rows).toHaveCount(20);
  for (const width of [1280, 1024, 390, 320]) {
    await page.setViewportSize({ width, height: 844 });
    const primary = indexPage.headerActions.getByRole('link', {
      name: 'Create',
      exact: true,
    });
    await expect(primary).toBeVisible();
    const scope = width > 1024 ? indexPage.headerActions : indexPage.toolbar;
    const more = scope.getByRole('button', { name: 'More', exact: true });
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
    await expect(indexPage.search).toBeVisible();
    await more.press('Enter');
    await expect(page.getByRole('menuitem').first()).toBeFocused();
    await page.getByRole('menu').press('Escape');
    await expect(more).toBeFocused();
    await indexPage.select('Action post 01');
    await expect(indexPage.search).toBeHidden();
    await expectControlsAboveTable();
    if (width === 1024) {
      // A short summary must leave the remaining width available to whole bulk commands.
      for (const name of [
        'Publish selected',
        'Publish all selected',
        'Feature selected',
      ]) {
        await expect(
          indexPage.toolbar.getByRole('button', { name, exact: true }),
        ).toBeVisible();
      }
    }
    await expect(
      page.getByRole('button', { name: 'View options', exact: true }),
    ).toHaveCount(0);
    await expect(primary).toBeVisible();
    await indexPage.toggleFilters();
    await expect(indexPage.search).toBeVisible();
    await expectControlsAboveTable();
    await indexPage.clearSelection();
    await expect(indexPage.search).toBeVisible();
    await expectControlsAboveTable();
    await expect(
      page.getByRole('columnheader', { name: 'Status', exact: true }),
    ).toHaveCount(0);
  }
  await page.unrouteAll({ behavior: 'wait' });
});

test('explicit selection crosses filters, restores history and survives parameter validation until success', async ({
  page,
  indexPage,
}) => {
  await indexPage.addFilter('Action post');
  await expect(indexPage.rows).toHaveCount(20);
  await indexPage.select('Action post 01');
  await indexPage.select('Action post 03');
  await indexPage.toggleFilters();
  await indexPage.addFilter('Status');
  await indexPage.selectValue('Published');
  await expect(indexPage.rows).toHaveCount(2);
  await expect(
    indexPage.toolbar.getByRole('button', { name: '2 selected', exact: true }),
  ).toBeVisible();
  await indexPage.select('Action post 02');
  await indexPage.showSelected();
  await expect(await indexPage.column('Title')).toHaveText([
    'Action post 01',
    'Action post 02',
    'Action post 03',
  ]);
  const allSelectedURL = page.url();
  await expect(
    page.getByRole('button', { name: 'Remove Status: is', exact: true }),
  ).toHaveCount(0);
  await indexPage.select('Action post 03', false);
  await expect(indexPage.rows).toHaveCount(2);
  await page.goBack();
  await expect(page).toHaveURL(allSelectedURL);
  await expect(indexPage.rows).toHaveCount(3);
  await page.goForward();
  await expect(indexPage.rows).toHaveCount(2);
  await indexPage.showAllRows();
  await expect(await indexPage.column('Title')).toHaveText([
    'Action post 02',
    'Action post 24',
  ]);
  await expect(
    indexPage.toolbar.getByRole('button', { name: '2 selected', exact: true }),
  ).toBeVisible();
  await indexPage.showSelected();
  await expect(indexPage.rows).toHaveCount(2);
  await indexPage.bulkAction('Feature selected');
  await expect
    .poll(() => new URL(page.url()).searchParams.has('selection'))
    .toBe(false);
  await expect(indexPage.search).toBeVisible();
  await page.goBack();
  await expect(indexPage.rows).toHaveCount(2);
  await page.reload(); // Inertia history restores cached props; reload verifies persisted effects.
  await expect(await indexPage.column('Featured')).toHaveText(['Yes', 'Yes']);
  const dialog = new ActionDialog(page);
  await indexPage.action('Publish', 'Action post 01');
  await dialog.submit('Publish');
  await expect(
    dialog.surface.getByText('The Published on field is required.', {
      exact: true,
    }),
  ).toBeVisible();
  expect(new URL(page.url()).searchParams.has('selection')).toBe(true);
  await dialog.setDate('2026-10-23');
  await dialog.submit('Publish');
  await expect(dialog.surface).toHaveCount(0);
  await expect
    .poll(() => new URL(page.url()).searchParams.has('selection'))
    .toBe(false);
  await expect(indexPage.search).toBeVisible();
  await expect(
    indexPage
      .row('Action post 01')
      .getByRole('cell', { name: 'Published', exact: true }),
  ).toBeVisible();
  await indexPage.select('Action post 01');
  await indexPage.showSelected();
  await expect(indexPage.rows).toHaveCount(1);
  await indexPage.clearSelection();
  await expect(indexPage.rows).toHaveCount(3);
  expect(new URL(page.url()).searchParams.has('selection')).toBe(false);
  await indexPage.select('Action post 02');
  await indexPage.showSelected();
  await expect(indexPage.rows).toHaveCount(1);
  await indexPage.select('Action post 02', false);
  await expect(indexPage.search).toBeVisible();
  await expect(indexPage.rows).toHaveCount(3);
  // Malformed external criteria in a selected view must retain the explicit recovery path.
  const invalid = new URL(page.url());
  invalid.searchParams.set('filters', '{');
  invalid.searchParams.set(
    'selection',
    JSON.stringify({ mode: 'ids', ids: [] }),
  );
  await page.goto(invalid.toString());
  await expect(page.getByRole('table')).toHaveCount(0);
  await page
    .getByRole('button', { name: 'Reset criteria', exact: true })
    .click();
  await expect(indexPage.rows).toHaveCount(20);
  await expect(indexPage.search).toBeEnabled();
  expect(new URL(page.url()).search).toBe('');
});

test('global selection unions previous IDs with current matching, excludes both and executes the actual set', async ({
  page,
  indexPage,
}) => {
  await indexPage.addFilter('Action post');
  await expect(indexPage.rows).toHaveCount(20);
  await indexPage.select('Action post 02');
  await indexPage.next();
  await expect(indexPage.rows).toHaveCount(6);
  await indexPage.select('Action post 24');
  await indexPage.toggleFilters();
  await indexPage.addFilter('Status');
  await indexPage.selectValue('Draft');
  await expect(indexPage.rows).toHaveCount(20);
  await indexPage.showSelected();
  await expect(indexPage.rows).toHaveCount(2);
  await indexPage.selectAllResults();
  await expect(indexPage.rows).toHaveCount(20);
  await expect(indexPage.search).toBeDisabled();
  await expect(
    page.getByRole('button', { name: 'Remove Status: is', exact: true }),
  ).toHaveCount(0);
  await indexPage.select('Action post 02', false);
  await expect(indexPage.row('Action post 02')).toHaveCount(0);
  await indexPage.select('Action post 01', false);
  await expect(indexPage.row('Action post 01')).toHaveCount(0);
  await indexPage.next();
  await expect(indexPage.rows).toHaveCount(4);
  await expect(indexPage.row('Action post 24')).toBeVisible();
  await page.goBack();
  await expect(indexPage.rows).toHaveCount(20);
  await expect(
    indexPage.toolbar.getByRole('button', {
      name: 'All results and previous selection · 2 excluded',
      exact: true,
    }),
  ).toBeVisible();
  await page.goForward();
  await expect(indexPage.rows).toHaveCount(4);
  await page.setViewportSize({ width: 390, height: 844 });
  await expect(
    indexPage.toolbar.getByRole('button', { name: 'More', exact: true }),
  ).toBeVisible();
  await indexPage.bulkAction('Feature selected');
  await expect
    .poll(() => new URL(page.url()).searchParams.has('selection'))
    .toBe(false);
  await expect(indexPage.search).toBeVisible();
  await page.setViewportSize({ width: 1280, height: 800 });
  await indexPage.removeFilter('Status: is');
  await expect(indexPage.rows).toHaveCount(20);
  await expect(
    indexPage
      .row('Action post 01')
      .getByRole('cell', { name: 'No', exact: true }),
  ).toBeVisible();
  await expect(
    indexPage
      .row('Action post 02')
      .getByRole('cell', { name: 'No', exact: true }),
  ).toBeVisible();
  await indexPage.addFilter('Featured');
  await indexPage.selectValue('Yes');
  await expect(indexPage.rows).toHaveCount(20);
  await indexPage.next();
  await expect(indexPage.rows).toHaveCount(4);
  await expect(
    indexPage
      .row('Action post 24')
      .getByRole('cell', { name: 'Yes', exact: true }),
  ).toBeVisible();
  // A global descriptor may be restored by history, but an unrelated criteria visit must not retarget it.
  await page.goBack();
  await expect(indexPage.rows).toHaveCount(20);
  await indexPage.select('Action post 03');
  await indexPage.selectAllResults();
  await page.goBack();
  await expect(indexPage.search).toBeVisible();
  await expect(
    indexPage.toolbar.getByRole('button', { name: /^All results/ }),
  ).toHaveCount(0);
});
