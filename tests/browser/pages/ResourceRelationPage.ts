import type { Page } from '@playwright/test';
export class ResourceRelationPage {
  constructor(readonly page: Page) {}
  get rows() {
    return this.page.locator('tbody tr');
  }
  get navigation() {
    return this.page.getByRole('navigation', {
      name: 'Record navigation',
      exact: true,
    });
  }
  async create() {
    const link = this.page.getByRole('link', { name: 'Create', exact: true });
    const url = await link.getAttribute('href');
    await link.click();
    if (url) await this.page.waitForURL(url);
  }
  async sort(column: string) {
    await this.page
      .getByRole('button', { name: new RegExp(`^Sort by ${column}(,|$)`) })
      .click();
  }
  async next() {
    await this.page
      .getByRole('button', { name: 'Go to next page', exact: true })
      .click();
  }
  async pageSize(size: number) {
    await this.page
      .getByRole('button', { name: 'Rows per page', exact: true })
      .click();
    await this.page
      .getByRole('menuitemradio', { name: String(size), exact: true })
      .click();
    await this.page.waitForURL(
      (url) => url.searchParams.get('per_page') === String(size),
    );
  }
  async view(text: string) {
    const link = this.rows
      .filter({ hasText: text })
      .getByRole('link', { name: 'View', exact: true });
    const url = await link.getAttribute('href');
    await link.click();
    if (url) await this.page.waitForURL(url);
  }
  async reset() {
    await this.page
      .getByRole('button', { name: 'Reset criteria', exact: true })
      .click();
    await this.page.waitForURL((url) => url.search === '');
  }
}
