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
