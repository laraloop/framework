import type { Page } from '@playwright/test';
export class ResourceDetailPage {
  constructor(readonly page: Page) {}
  get values() {
    return this.page.locator('dd');
  }
  value(label: string) {
    return this.page
      .locator('dt')
      .filter({ hasText: new RegExp(`^${label}$`) })
      .locator('xpath=following-sibling::dd[1]');
  }
  async relation(label: string) {
    const link = this.page
      .getByRole('navigation', { name: 'Record navigation', exact: true })
      .getByRole('link', { name: label, exact: true });
    const url = await link.getAttribute('href');
    await link.click();
    if (url) await this.page.waitForURL(url);
  }
  get editLink() {
    return this.page.getByRole('link', { name: 'Edit', exact: true });
  }
  async edit() {
    await this.editLink.click();
  }
  async index() {
    const link = this.page.getByRole('link', {
      name: 'All records',
      exact: true,
    });
    const url = await link.getAttribute('href');
    await link.click();
    if (url) await this.page.waitForURL(url);
  }
}
