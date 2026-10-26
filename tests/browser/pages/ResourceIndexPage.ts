import type { Page } from '@playwright/test';
export class ResourceIndexPage {
  constructor(
    readonly page: Page,
    readonly path = '/admin/posts',
  ) {}
  get emptyState() {
    return this.page
      .getByRole('status')
      .filter({ has: this.page.getByRole('heading') });
  }
  async resetCriteria() {
    await this.emptyState
      .getByRole('button', { name: 'Reset criteria', exact: true })
      .click();
    await this.page.waitForURL(this.path);
  }
  get rows() {
    return this.page.locator('tbody tr');
  }
  async column(label: string) {
    const headers = await this.page.getByRole('columnheader').allTextContents();
    const index = headers.findIndex((text) => text.trim() === label);
    if (index < 0) throw new Error(`Column is not visible: ${label}`);
    return this.rows.locator(`td:nth-child(${index + 1})`);
  }
  get headerActions() {
    return this.page.getByRole('group', { name: 'Page actions', exact: true });
  }
  get toolbar() {
    return this.page
      .getByRole('toolbar', { name: 'Table actions', exact: true })
      .or(this.page.getByRole('group', { name: 'Table actions', exact: true }));
  }
  async selectAllResults() {
    await this.selectionCommand('Select all matching');
  }
  async clearSelection() {
    await this.selectionCommand('Clear');
  }
  async selectionCommand(label: string) {
    await this.toolbar
      .getByRole('button', { name: /^(\d+ selected|All results)/ })
      .click();
    await this.page.getByRole('menuitem', { name: label, exact: true }).click();
  }
  async showSelected() {
    await this.selectionCommand('Show selected');
  }
  async showAllRows() {
    await this.selectionCommand('Show all rows');
  }
  async toggleFilters() {
    await this.toolbar
      .getByRole('button', { name: 'Filters', exact: true })
      .click();
  }
  get content() {
    return this.page.locator('[scroll-region]:not([role="main"])');
  }
  async collapseSidebar() {
    await this.page
      .getByRole('button', { name: 'Collapse sidebar', exact: true })
      .press('Enter');
  }
  async navigate(label: string) {
    await this.page.getByRole('link', { name: label, exact: true }).click();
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
  async addFilter(label: string) {
    await this.search.fill(label);
    await this.search.press('Enter');
  }
  async operator(label: string) {
    await this.page
      .getByRole('combobox', { name: 'Operator', exact: true })
      .click();
    await this.page.getByRole('option', { name: label, exact: true }).click();
  }
  async selectValue(label: string) {
    await this.page
      .getByRole('combobox', { name: 'Value', exact: true })
      .click();
    await this.page.getByRole('option', { name: label, exact: true }).click();
  }
  async editFilter(label: string) {
    await this.page.getByRole('button', { name: label, exact: true }).click();
  }
  async removeFilter(label: string) {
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
    if (!selected && new URL(this.page.url()).searchParams.has('selection')) {
      // This visit removes the row; setChecked would recheck a detached checkbox after the click.
      if (await checkbox.isChecked()) await checkbox.click();
    } else {
      await checkbox.setChecked(selected);
    }
  }
  async action(label: string, title?: string) {
    if (!title) await this.page.waitForURL((url) => url.pathname === this.path);
    const scope = title ? this.row(title) : this.headerActions.or(this.toolbar);
    const trigger = scope
      .getByRole('button', { name: label, exact: true })
      .or(scope.getByRole('link', { name: label, exact: true }));
    if (await trigger.isVisible()) await trigger.click();
    else {
      await scope
        .getByRole('button', {
          name: title ? 'More actions' : 'More',
          exact: true,
        })
        .click();
      await this.page
        .getByRole('menuitem', { name: label, exact: true })
        .click();
    }
  }
  async bulkAction(label: string) {
    const toolbar = this.toolbar;
    const trigger = toolbar.getByRole('button', { name: label, exact: true });
    if (await trigger.isVisible()) await trigger.click();
    else {
      await toolbar.getByRole('button', { name: 'More', exact: true }).click();
      await this.page
        .getByRole('menuitem', { name: label, exact: true })
        .click();
    }
  }
  async goto() {
    await this.page.goto(this.path);
  }
  async create() {
    await this.action('Create');
  }
  get main() {
    return this.page.getByRole('main');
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
    await this.page
      .getByRole('button', { name: 'Go to next page', exact: true })
      .click();
  }
  async view(title: string) {
    const link = this.rows
      .filter({ hasText: title })
      .getByRole('link', { name: 'View', exact: true });
    const destination = await link.getAttribute('href');
    if (!destination) throw new Error('Missing record URL.');
    await link.click();
    await this.page.waitForURL(destination);
  }
}
