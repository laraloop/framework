import type { Page } from '@playwright/test';
export class ResourceDetailPage {
  constructor(readonly page: Page) {}
  get values() {
    return this.page.locator('dd');
  }
  get editLink() {
    return this.page.getByRole('link', { name: 'Edit', exact: true });
  }
  async edit() {
    await this.editLink.click();
  }
  async index() {
    await this.page
      .getByRole('link', { name: 'All records', exact: true })
      .click();
  }
}
