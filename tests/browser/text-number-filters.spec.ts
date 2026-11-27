import { test, expect } from './fixtures';
import { ResourceIndexPage } from './pages/ResourceIndexPage';
import { AppShell } from './pages/AppShell';

const path = '/admin/primitive-posts';

test('text filter edits operators, coexists with free search and survives navigation', async ({
  page,
}) => {
  const index = new ResourceIndexPage(page, path);
  await index.goto();
  await index.simpleSearch.fill('First line');
  await index.simpleSearch.press('Enter');
  await expect(index.rows).toHaveCount(3);
  await index.addFilter('Title');
  await index.textValue('01');
  await index.apply.click();
  await expect(index.rows).toHaveCount(1);
  await expect(index.row('Foundation post 01')).toBeVisible();
  await page.reload();
  await index.editFilter('Title: contains');
  await index.operator('ends with');
  await index.textValue('02');
  await index.apply.click();
  await expect(index.row('Foundation post 02')).toBeVisible();
  expect(index.criteria().find((filter) => filter.field === 'title')).toEqual({
    field: 'title',
    operator: 'ends_with',
    value: { type: 'string', value: '02' },
  });
  await index.sort('Quantity');
  await expect(page).toHaveURL(/sort=quantity/);
  await page.reload();
  await expect(index.row('Foundation post 02')).toBeVisible();
  await index.removeFilter('Title: ends with');
  await expect(index.rows).toHaveCount(3);
  expect(index.criteria().map((filter) => filter.field)).toEqual(['__search']);
});

test('native numbers keep zero, decimal units and two inclusive thresholds', async ({
  page,
}) => {
  const index = new ResourceIndexPage(page, path);
  await index.goto();
  await index.addFilter('Quantity');
  await index.numberValue('0');
  await index.apply.click();
  await expect(index.row('Foundation post 01')).toBeVisible();
  await expect(index.rows).toHaveCount(1);
  expect(index.criteria()[0].value).toEqual({ type: 'integer', value: 0 });
  await index.editFilter('Quantity: is');
  await index.operator('greater than or equal to');
  await index.numberValue('2');
  await index.apply.click();
  await expect(index.rows).toHaveCount(2);
  await index.addFilter('Quantity');
  await index.operator('less than or equal to');
  await index.numberValue('10');
  await index.apply.click();
  await expect.poll(() => index.criteria().length).toBe(2);
  await expect(index.rows).toHaveCount(2);
  await page.reload();
  expect(index.criteria().map((filter) => filter.value.value)).toEqual([2, 10]);
  await index.addFilter('Rating');
  await expect(page.getByText('points', { exact: true })).toBeVisible();
  await index.numberValue('1.3');
  await index.apply.click();
  await expect(index.rows).toHaveCount(1);
  await expect(index.row('Foundation post 03')).toBeVisible();
  expect(index.criteria()[2].value).toEqual({ type: 'float', value: 1.3 });
  await page.reload();
  await expect(index.row('Foundation post 03')).toBeVisible();
  await index.removeFilter('Rating: is');
  await expect(index.rows).toHaveCount(2);
  await index.removeFilter('Quantity: less than or equal to');
  await index.removeFilter('Quantity: greater than or equal to');
  await expect(index.rows).toHaveCount(25);
});

test('representable invalid numbers retain their token and error, malformed shapes reset', async ({
  page,
}) => {
  const index = new ResourceIndexPage(page, path);
  const criteria = [
    { field: 'rating', operator: 'is', value: { type: 'float', value: 6 } },
  ];
  await page.goto(
    `${path}?${new URLSearchParams({ filters: JSON.stringify(criteria) })}`,
  );
  const error = page
    .getByRole('main')
    .getByText('Rating: The Rating field must not be greater than 5.', {
      exact: true,
    });
  await expect(error).toBeVisible();
  await expect(page.getByRole('table')).toHaveCount(0);
  await index.editFilter('Rating: is');
  await expect(
    page.getByRole('spinbutton', { name: 'Value', exact: true }),
  ).toHaveValue('6');
  expect(index.criteria()).toEqual(criteria);
  await index.numberValue('1.3');
  await index.apply.click();
  await expect(error).toBeHidden();
  await expect(index.row('Foundation post 03')).toBeVisible();
  const malformed = [
    {
      field: 'quantity',
      operator: 'is',
      value: { type: 'integer', value: '0' },
    },
  ];
  await page.goto(
    `${path}?${new URLSearchParams({ filters: JSON.stringify(malformed) })}`,
  );
  await expect(page.getByRole('table')).toHaveCount(0);
  await page
    .getByRole('button', { name: 'Reset criteria', exact: true })
    .click();
  await expect(page).toHaveURL(path);
  await expect(index.rows).toHaveCount(25);
});

test.describe('touch text and number filters', () => {
  test.use({
    viewport: { width: 390, height: 844 },
    hasTouch: true,
    isMobile: true,
  });
  test('native controls apply and remove in Light and Dark without page overflow', async ({
    page,
  }) => {
    const index = new ResourceIndexPage(page, path);
    const shell = new AppShell(page);
    await index.goto();
    for (const mode of ['Light', 'Dark'] as const) {
      await shell.mode(mode);
      await expect(shell.colorMode).toBeFocused();
      await index.openSearchSheet();
      await page
        .getByRole('dialog')
        .getByRole('button', { name: 'Title', exact: true })
        .click();
      await index.textValue('Foundation');
      await page
        .getByRole('dialog')
        .getByRole('button', { name: 'Add filter', exact: true })
        .click();
      await index.confirmSearchSheet();
      await expect.poll(() => index.criteria().length).toBe(1);
      await expect(index.rows).toHaveCount(25);
      await index.openSearchSheet();
      await index.searchSheet
        .getByRole('button', { name: 'Add filter', exact: true })
        .click();
      await page
        .getByRole('dialog')
        .getByRole('button', { name: 'Quantity', exact: true })
        .click();
      await index.numberValue('0');
      await page
        .getByRole('dialog')
        .getByRole('button', { name: 'Add filter', exact: true })
        .click();
      await index.confirmSearchSheet();
      await expect(index.row('Foundation post 01')).toBeVisible();
      await expect(index.rows).toHaveCount(1);
      expect(
        await page.evaluate(
          () => document.documentElement.scrollWidth <= innerWidth,
        ),
      ).toBe(true);
      await index.openSearchSheet();
      await index.searchSheet
        .getByRole('button', { name: 'Remove Quantity filter', exact: true })
        .click();
      await index.confirmSearchSheet();
      await expect.poll(() => index.criteria().length).toBe(1);
      await index.openSearchSheet();
      await index.searchSheet
        .getByRole('button', { name: 'Remove Title filter', exact: true })
        .click();
      await index.confirmSearchSheet();
      await expect.poll(() => index.criteria().length).toBe(0);
      await expect(index.rows).toHaveCount(25);
    }
  });
});
