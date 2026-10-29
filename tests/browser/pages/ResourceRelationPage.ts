import { ResourceTableControls } from './ResourceTableControls';
import type { Page } from '@playwright/test';
export class ResourceRelationPage extends ResourceTableControls {
  constructor(page: Page) {
    super(page);
  }
  get navigation() {
    return this.page.getByRole('navigation', {
      name: 'Record navigation',
      exact: true,
    });
  }
  async create() {
    const link = this.page
      .getByRole('link', { name: 'Create', exact: true })
      .or(this.page.getByRole('button', { name: 'Create', exact: true }));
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
