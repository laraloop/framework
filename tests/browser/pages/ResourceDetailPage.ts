import { clickAction } from './actionTrigger';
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
  async editRelation(label: string) {
    await clickAction(
      this.page,
      this.page.getByRole('group', { name: label, exact: true }),
      'Edit',
      'Actions',
      true,
    );
  }
  async edit() {
    await clickAction(
      this.page,
      this.page.getByRole('group', { name: 'Page actions', exact: true }),
      'Edit',
      'Actions',
      true,
    );
  }
  async index() {
    const opener = this.page.getByRole('button', {
      name: 'Open navigation',
      exact: true,
    });
    // Keyboard activation avoids hovering the Panel switcher as the drawer enters.
    if (await opener.isVisible()) await opener.press('Enter');
    const link = this.page.locator('a[aria-current="page"]');
    const href = await link.getAttribute('href');
    await link.click();
    if (href) await this.page.waitForURL(href);
  }
}
