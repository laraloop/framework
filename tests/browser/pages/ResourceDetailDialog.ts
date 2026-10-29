import type { Page } from '@playwright/test';

export class ResourceDetailDialog {
  constructor(readonly page: Page) {}
  get root() {
    return this.page.getByRole('dialog');
  }
  get closeButton() {
    return this.root.getByRole('button', { name: 'Close', exact: true });
  }
  get fullPageLink() {
    return this.root.getByRole('link', { name: 'Open full page', exact: true });
  }
  async close() {
    await this.closeButton.click();
  }
  async fullPage() {
    const url = await this.fullPageLink.getAttribute('href');
    await this.fullPageLink.click();
    if (url) await this.page.waitForURL(url);
  }
}
