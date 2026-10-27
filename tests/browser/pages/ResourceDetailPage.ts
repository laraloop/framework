import type { Page } from '@playwright/test';
export class ResourceDetailPage {
  constructor(readonly page: Page) {}
  async back(label: string) {
    const link = this.page
      .getByRole('group', { name: 'Page actions', exact: true })
      .getByRole('link', { name: label, exact: true });
    const url = await link.getAttribute('href');
    await link.click();
    if (url) await this.page.waitForURL(url);
  }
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
    const url = await this.editLink.getAttribute('href');
    await this.editLink.click();
    if (url) await this.page.waitForURL(url);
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
