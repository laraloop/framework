import type { Page } from '@playwright/test';
export class ResourceIndexPage {
  constructor(
    readonly page: Page,
    readonly path = '/admin/posts',
  ) {}
  get rows() {
    return this.page.locator('tbody tr');
  }
  get titles() {
    return this.rows.locator('td:first-child');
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
  async goto() {
    await this.page.goto(this.path);
  }
  async create() {
    await this.page.getByRole('link', { name: 'Create', exact: true }).click();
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
