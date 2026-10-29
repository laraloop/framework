import { test, expect } from './fixtures';
import { ResourceIndexPage } from './pages/ResourceIndexPage';
import { ActionDialog } from './pages/ActionDialog';

test.use({ seeder: 'RecordDeletionSeeder' });

test('row Delete cancels safely, then search and Deleted filter lead to Detail Restore', async ({
  page,
  detailPage,
}) => {
  const notes = new ResourceIndexPage(page, '/admin/notes');
  const dialog = new ActionDialog(page);
  await notes.goto();
  await notes.action('Delete', 'Review note 01');
  await expect(dialog.surface).toHaveAttribute('role', 'alertdialog');
  await expect(
    dialog.surface.getByRole('button', { name: 'Cancel', exact: true }),
  ).toBeFocused();
  await dialog.cancel();
  await expect(notes.row('Review note 01')).toBeVisible();
  await notes.action('Delete', 'Review note 01');
  await dialog.submit('Delete');
  await expect(notes.row('Review note 01')).toHaveCount(0);
  await notes.addFilter('Deletion status');
  await notes.selectValue('Deleted');
  await notes.search.focus();
  await notes.search.fill('Review note 01');
  await notes.search.press('Enter');
  await expect(notes.rows).toHaveCount(1);
  await page.reload();
  await expect(notes.rows).toHaveCount(1);
  await notes.view('Review note 01');
  await expect(detailPage.editLink).toHaveCount(0);
  await dialog.openFromHeader('Restore');
  await dialog.submit('Restore');
  await expect(dialog.surface).toHaveCount(0);
  await expect(page).toHaveURL('/admin/notes/1');
  await expect(detailPage.editLink).toBeVisible();
  await expect(detailPage.editLink).toHaveAttribute('data-variant', 'primary');
  await detailPage.index();
  await expect(notes.row('Review note 01')).toBeVisible();
});

test('ForceDelete states its finality, cancels, then removes the record and returns to Index', async ({
  page,
  detailPage,
}) => {
  const notes = new ResourceIndexPage(page, '/admin/notes');
  const dialog = new ActionDialog(page);
  await notes.goto();
  await notes.addFilter('Deletion status');
  await notes.selectValue('Deleted');
  await notes.view('Review note 02');
  await dialog.openFromHeader('Delete permanently');
  await expect(dialog.surface).toContainText('This cannot be undone.');
  await dialog.cancel();
  await expect(detailPage.value('Title')).toHaveText('Review note 02');
  await dialog.openFromHeader('Delete permanently');
  await dialog.submit('Delete permanently');
  await expect(page).toHaveURL('/admin/notes');
  await notes.addFilter('Deletion status');
  await notes.selectValue('All');
  await notes.search.focus();
  await notes.search.fill('Review note 02');
  await notes.search.press('Enter');
  await expect(notes.emptyState).toBeVisible();
});

test('global mixed selection excludes one active row across pages and rejects a non-applicable Restore', async ({
  page,
}) => {
  const notes = new ResourceIndexPage(page, '/admin/notes');
  const dialog = new ActionDialog(page);
  await notes.goto();
  await notes.addFilter('Deletion status');
  await notes.selectValue('All');
  await expect(notes.rows).toHaveCount(10);
  await notes.select('Review note 01');
  await notes.selectAllResults();
  await notes.select('Review note 01', false);
  await notes.bulkAction('Delete');
  await expect(dialog.surface).toContainText('All results selected');
  await dialog.submit('Delete');
  await expect(notes.selectionSummary).toHaveCount(0);
  await notes.editFilter('Deletion status: is');
  await notes.selectValue('Deleted');
  await notes.setPageSize(100);
  await expect(notes.rows).toHaveCount(31);
  await notes.editFilter('Deletion status: is');
  await notes.selectValue('Active');
  await expect(notes.rows).toHaveCount(1);
  await expect(notes.row('Review note 01')).toBeVisible();
  await notes.select('Review note 01');
  await notes.bulkAction('Restore');
  await dialog.submit('Restore');
  await expect(
    page.getByText('No records to process.', { exact: true }),
  ).toBeVisible();
  await expect(notes.row('Review note 01')).toBeVisible();
});

test('Delete from Edit returns to the canonical Index without saving pending inputs', async ({
  page,
  formPage,
}) => {
  const notes = new ResourceIndexPage(page, '/admin/notes');
  const dialog = new ActionDialog(page);
  await notes.goto();
  await notes.action('Edit', 'Review note 03');
  await formPage.fillTitle('Unsaved title');
  await dialog.openFromHeader('Delete');
  await dialog.submit('Delete');
  await expect(page).toHaveURL('/admin/notes');
  await notes.addFilter('Deletion status');
  await notes.selectValue('Deleted');
  await expect(notes.row('Review note 03')).toBeVisible();
  await expect(notes.row('Unsaved title')).toHaveCount(0);
});
