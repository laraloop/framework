import { clickAction } from './actionTrigger';
import type { Page } from '@playwright/test';
export class ResourceTableControls {
  constructor(readonly page: Page) {}
  get rows() {
    return this.page.locator('tbody tr');
  }
  async column(label: string) {
    const headers = await this.page.getByRole('columnheader').allTextContents();
    const index = headers.findIndex((text) => text.trim() === label);
    if (index < 0) throw new Error(`Column is not visible: ${label}`);
    return this.rows.locator(`td:nth-child(${index + 1})`);
  }
  get toolbar() {
    return this.page
      .getByRole('toolbar', { name: 'Table actions', exact: true })
      .or(this.page.getByRole('group', { name: 'Table actions', exact: true }));
  }
  get selectionSummary() {
    return this.toolbar.getByText(/^(\d+ selected|All selected)/);
  }
  get selectAll() {
    return this.toolbar.getByRole('button', {
      name: 'Select all',
      exact: true,
    });
  }
  get unselectAll() {
    return this.toolbar.getByRole('button', {
      name: 'Clear selection',
      exact: true,
    });
  }
  async selectAllResults() {
    await this.selectAll.click();
  }
  async clearSelection() {
    await this.unselectAll.click();
  }
  async toggleFilters() {
    await this.toolbar
      .getByRole('button', { name: /^Advanced search/ })
      .click();
  }
  get simpleSearch() {
    return this.page.getByRole('textbox', { name: 'Search', exact: true });
  }
  quickFilter(label: string) {
    return this.page.getByRole('combobox', { name: label, exact: true });
  }
  async quickValue(label: string, option: string) {
    await this.quickFilter(label).click();
    await this.page.getByRole('option', { name: option, exact: true }).click();
  }
  segmentedOption(option: string) {
    return this.page.getByRole('radio', { name: option, exact: true });
  }
  async clearQuickFilter(label: string) {
    await this.page
      .getByRole('button', { name: `Clear ${label}`, exact: true })
      .click();
  }
  async clearFilters() {
    await this.page
      .getByRole('button', { name: 'Clear filters', exact: true })
      .click();
  }
  get content() {
    return this.page.locator('[scroll-region]:not([role="main"])');
  }
  get searchField() {
    return this.page.getByRole('group', { name: 'Search', exact: true });
  }
  get search() {
    return this.page.getByRole('combobox', { name: 'Search', exact: true });
  }
  get apply() {
    return this.page.getByRole('button', { name: 'Apply', exact: true });
  }
  async showAdvanced() {
    const toggle = this.toolbar.getByRole('button', {
      name: /^Advanced search/,
    });
    if ((await toggle.getAttribute('aria-pressed')) !== 'true')
      await this.toggleFilters();
  }
  async addFilter(label: string) {
    await this.showAdvanced();
    // unfocusedInline collapses the native input until it receives focus.
    await this.search.focus();
    await this.search.fill(label);
    await this.search.press('Enter');
  }
  async operator(label: string) {
    await this.page
      .getByRole('combobox', { name: 'Operator', exact: true })
      .click();
    await this.page.getByRole('option', { name: label, exact: true }).click();
  }
  async textValue(value: string) {
    await this.page
      .getByRole('textbox', { name: 'Value', exact: true })
      .fill(value);
  }
  async numberValue(value: string) {
    const input = this.page.getByRole('spinbutton', {
      name: 'Value',
      exact: true,
    });
    await input.fill(value);
    // NumberInput commits its draft on blur before PowerSearch can apply it.
    await input.press('Tab');
  }
  async selectValue(label: string) {
    await this.page
      .getByRole('combobox', { name: 'Value', exact: true })
      .click();
    await this.page.getByRole('option', { name: label, exact: true }).click();
  }
  async editFilter(label: string) {
    await this.showAdvanced();
    await this.page.getByRole('button', { name: label, exact: true }).click();
  }
  async removeFilter(label: string) {
    await this.showAdvanced();
    await this.page
      .getByRole('button', { name: `Remove ${label}`, exact: true })
      .click();
  }
  criteria() {
    return JSON.parse(
      new URL(this.page.url()).searchParams.get('filters') ?? '[]',
    ) as {
      field: string;
      operator: string;
      value: { type: string; value?: unknown };
    }[];
  }
  row(title: string) {
    return this.rows.filter({
      has: this.page.getByRole('cell', { name: title, exact: true }),
    });
  }
  async select(title: string, selected = true) {
    const checkbox = this.row(title).getByRole('checkbox');
    await checkbox.setChecked(selected);
  }
  async rowAction(title: string, label: string) {
    await clickAction(this.page, this.row(title), label, 'More actions');
  }
  async bulkAction(label: string) {
    await clickAction(this.page, this.toolbar, label, 'Bulk actions');
  }
  get pageSize() {
    return this.page.getByRole('button', {
      name: 'Rows per page',
      exact: true,
    });
  }
  async setPageSize(size: number) {
    await this.pageSize.click();
    await this.page
      .getByRole('menuitemradio', { name: String(size), exact: true })
      .click();
    await this.page.waitForURL(
      (url) => url.searchParams.get('per_page') === String(size),
    );
  }
  async next() {
    const previous = this.page.url();
    await this.page
      .getByRole('button', { name: 'Go to next page', exact: true })
      .click();
    await this.page.waitForURL((url) => url.href !== previous);
  }
  async view(title: string) {
    const row = this.rows.filter({ hasText: title });
    await row.waitFor({ state: 'visible' });
    await clickAction(this.page, row, 'View', 'More actions', true);
  }

  async sort(column: string) {
    await this.page
      .getByRole('button', { name: new RegExp(`^Sort by ${column}(,|$)`) })
      .click();
  }
}
