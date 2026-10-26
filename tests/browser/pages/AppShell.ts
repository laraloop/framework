import type { Page } from '@playwright/test';
export class AppShell {
  constructor(readonly page: Page) {}
  get resize() {
    return this.page.getByRole('separator', {
      name: 'Resize sidebar',
      exact: true,
    });
  }
  get colorMode() {
    return this.page.getByRole('button', { name: 'Color mode', exact: true });
  }
  async mode(label: 'Light' | 'Dark' | 'System') {
    await this.colorMode.click();
    await this.page
      .getByRole('menuitemradio', { name: label, exact: true })
      .click();
  }
  async collapse() {
    await this.page
      .getByRole('button', { name: 'Collapse sidebar', exact: true })
      .press('Enter');
  }
  async expand() {
    await this.page
      .getByRole('button', { name: 'Expand sidebar', exact: true })
      .press('Enter');
  }
  async openNavigation() {
    await this.page
      .getByRole('button', { name: 'Open navigation', exact: true })
      .click();
  }
}
