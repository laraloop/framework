import { test, expect } from './fixtures';
import { ResourceIndexPage } from './pages/ResourceIndexPage';

test.use({ seeder: 'RelatedTablesSeeder' });

test('Italian Table keeps criteria values, native controls, selection plurals and panel navigation', async ({
  page,
}) => {
  const index = new ResourceIndexPage(page, '/localization/posts');
  await page.goto('/localization/posts');
  await expect(page.locator('html')).toHaveAttribute('lang', 'it');
  await expect(page.getByRole('navigation', { name: 'Risorse' })).toBeVisible();
  await expect(
    page.getByRole('button', { name: 'Pagina successiva', exact: true }),
  ).toBeVisible();
  await expect(
    page.getByRole('button', {
      name: 'Vai alla pagina precedente',
      exact: true,
    }),
  ).toBeVisible();
  await page
    .getByRole('button', { name: 'Opzioni vista', exact: true })
    .click();
  await page.getByRole('tab', { name: 'Densità', exact: true }).click();
  await expect(
    page.getByRole('radio', { name: 'Compatta', exact: true }),
  ).toBeVisible();
  await page.keyboard.press('Escape');
  await page
    .getByRole('combobox', { name: 'Stato', exact: true })
    .press('ArrowDown');
  await page.getByRole('option', { name: 'Bozza', exact: true }).click();
  await expect(page).toHaveURL(/draft/);
  const row = index.row('Foundation post 01');
  await row.getByRole('checkbox').check();
  await expect(
    page.getByRole('status').filter({ hasText: /^1 selezionato$/ }),
  ).toBeVisible();
  await index.row('Foundation post 03').getByRole('checkbox').check();
  await expect(
    page.getByRole('status').filter({ hasText: /^2 selezionati$/ }),
  ).toBeVisible();
  await page
    .getByRole('button', { name: 'Cancella selezione', exact: true })
    .click();
  await page
    .getByRole('button', { name: 'Ricerca avanzata', exact: true })
    .click();
  await page.getByRole('combobox', { name: 'Cerca', exact: true }).focus();
  await expect(
    page.getByRole('combobox', { name: 'Cerca', exact: true }),
  ).toBeVisible();
  await expect(page.getByText('Bozza', { exact: true }).first()).toBeVisible();
  const requests: string[] = [];
  page.on('request', (request) => {
    if (request.isNavigationRequest()) requests.push(request.url());
  });
  await index.navigate('Articoli estesi');
  await expect(page).toHaveURL('/localization/extended-posts');
  expect(requests).toEqual([]); // Inertia within the Panel.
  await page.getByRole('link', { name: 'Crea', exact: true }).click();
  await expect(
    page.getByRole('button', { name: 'Salva modifiche', exact: true }),
  ).toBeVisible();
  await page.goto('/admin/posts');
  await expect(page.locator('html')).toHaveAttribute('lang', 'en');
  await expect(
    page.getByRole('heading', { name: 'Posts', exact: true }),
  ).toBeVisible();
  expect(requests.some((url) => url.endsWith('/admin/posts'))).toBe(true);
});

test('PHP overrides, local extension count, validation and Calendar share the same context', async ({
  page,
}) => {
  await page.goto('/localization/extended-posts/create');
  const title = page.getByRole('textbox', { name: 'Titolo', exact: true });
  await expect(
    page.getByRole('status', { name: 'Word count', exact: true }),
  ).toBeVisible();
  const requests: string[] = [];
  page.on('request', (request) => requests.push(request.url()));
  await expect(
    page.getByRole('status').filter({ hasText: /^0 parole$/ }),
  ).toBeVisible();
  await title.fill('Una');
  await expect(
    page.getByRole('status').filter({ hasText: /^1 parola$/ }),
  ).toBeVisible();
  await title.fill('Una prova');
  await expect(
    page.getByRole('status').filter({ hasText: /^2 parole$/ }),
  ).toBeVisible();
  expect(requests).toEqual([]);
  await title.fill('');
  await page
    .getByRole('button', { name: 'Salva modifiche', exact: true })
    .click();
  await expect(
    page
      .locator('form')
      .getByText('Il campo Titolo è obbligatorio.', { exact: true }),
  ).toBeVisible();
  await title.fill('Prova localizzata');
  await page
    .getByRole('combobox', { name: 'Data pubblicazione', exact: true })
    .press('ArrowDown');
  await expect(
    page.getByRole('dialog', { name: 'Scegli una data', exact: true }),
  ).toBeVisible();
  await expect(
    page.getByRole('button', { name: 'Mese successivo', exact: true }),
  ).toBeVisible();
  await page.keyboard.press('Escape');
  await page
    .getByRole('button', { name: 'Salva modifiche', exact: true })
    .click();
  await expect(page).toHaveURL(/\/localization\/extended-posts\/\d+\/edit$/);
  await expect(
    page.getByRole('textbox', { name: 'Titolo', exact: true }),
  ).toHaveValue('Prova localizzata');
  await expect(
    page
      .getByRole('region', { name: 'Notifiche' })
      .getByText('Salvato', { exact: true }),
  ).toHaveCount(1);
  await page
    .getByRole('button', { name: 'Ignora la notifica', exact: true })
    .click();
  await title.fill('Prova aggiornata');
  await page
    .getByRole('button', { name: 'Salva modifiche', exact: true })
    .click();
  await expect(
    page
      .getByRole('region', { name: 'Notifiche' })
      .getByText('Salvato', { exact: true }),
  ).toHaveCount(1);
  await page.reload();
  await expect(title).toHaveValue('Prova aggiornata');
});

test('Related, Typeahead, Action confirmation, Dialog and side panel use Italian through portals', async ({
  page,
  formPage,
}) => {
  await page.goto('/localization/comments/create');
  await formPage.openTab('Articolo');
  await formPage.searchRelation('Articolo', 'Related review A');
  await formPage.chooseRelation('Related review A');
  await formPage.openTab('Contenuto');
  await page
    .getByRole('textbox', { name: 'Commento', exact: true })
    .fill('Commento italiano');
  await page
    .getByRole('button', { name: 'Salva modifiche', exact: true })
    .click();
  await expect(page).toHaveURL(/\/localization\/comments\/[^/]+\/edit$/);
  await expect(
    page.getByRole('textbox', { name: 'Commento', exact: true }),
  ).toHaveValue('Commento italiano');
  await page.goto('/localization/form-dialog-posts');
  await page.getByRole('button', { name: 'Crea', exact: true }).click();
  const dialog = page.getByRole('dialog');
  await expect(
    dialog.getByRole('button', { name: 'Salva modifiche', exact: true }),
  ).toBeVisible();
  await dialog.getByRole('button', { name: 'Annulla', exact: true }).click();
  await page.goto('/localization/panel-posts');
  await page.getByRole('button', { name: 'Crea', exact: true }).click();
  await expect(
    page.getByRole('region', { name: 'Pannello del record', exact: true }),
  ).toBeVisible();
  await page.getByRole('button', { name: 'Annulla', exact: true }).click();
  await page.goto('/localization/posts');
  await page
    .getByRole('row')
    .filter({ hasText: 'Foundation post 01' })
    .getByRole('checkbox')
    .check();
  await page
    .getByRole('button', { name: 'Pubblica selezionati', exact: true })
    .click();
  await expect(page.getByRole('alertdialog')).toContainText(
    'Conferma questa operazione.',
  );
  await page.getByRole('button', { name: 'Annulla', exact: true }).click();
  await page.goto(
    '/localization/related-table-posts/Related%20review%20A/comments',
  );
  await expect(
    page.getByRole('heading', { name: 'Commenti', exact: true }),
  ).toBeVisible();
  await expect(
    page.getByRole('cell', { name: 'A Review comment 01', exact: true }),
  ).toBeVisible();
});

test('mobile Italian toolbar and view options stay reachable', async ({
  page,
}) => {
  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto('/localization/posts');
  await page
    .getByRole('button', { name: 'Opzioni vista', exact: true })
    .click();
  await expect(
    page.getByRole('dialog', { name: 'Opzioni vista', exact: true }),
  ).toBeVisible();
  await page.getByRole('tab', { name: 'Colonne fisse', exact: true }).click();
  await expect(
    page.getByRole('checkbox', { name: 'Colonna iniziale', exact: true }),
  ).toBeVisible();
  await page.screenshot({
    path: test.info().outputPath('localization-mobile-options.png'),
  });
  // Narrow viewport with a fine pointer uses a Popover, not a BottomSheet.
  await page
    .getByRole('dialog', { name: 'Opzioni vista', exact: true })
    .press('Escape');
  await expect(
    page.getByRole('dialog', { name: 'Opzioni vista', exact: true }),
  ).not.toBeVisible();
  await page.screenshot({
    path: test.info().outputPath('localization-mobile.png'),
  });
});
