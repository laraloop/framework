import type { Page } from '@playwright/test';
export class ResourceFormPage {
  constructor(readonly page: Page) {}
  get title() {
    return this.page.getByRole('textbox', { name: 'Title', exact: true });
  }
  get date() {
    return this.page.getByRole('combobox', {
      name: 'Published on',
      exact: true,
    });
  }
  get featured() {
    return this.page.getByRole('checkbox', { name: 'Featured', exact: true });
  }
  async fillTitle(value: string) {
    await this.title.fill(value);
  }
  async selectStatus(label: string) {
    await this.page
      .getByRole('combobox', { name: 'Status', exact: true })
      .press('ArrowDown');
    await this.page.getByRole('option', { name: label, exact: true }).click();
  }
  async setDate(value: string) {
    await this.date.fill(value);
    await this.date.press('Tab');
  }
  async clearDate() {
    await this.page
      .getByRole('button', { name: 'Clear Published on', exact: true })
      .click();
  }
  async setFeatured(value: boolean) {
    await this.featured.setChecked(value);
  }
  async save() {
    await this.page.getByRole('button', { name: 'Save', exact: true }).click();
  }
  async view() {
    const header = this.page.getByRole('group', {
      name: 'Page actions',
      exact: true,
    });
    const link = header.getByRole('link', { name: 'View', exact: true });
    if (await link.isVisible()) await link.click();
    else {
      await header
        .getByRole('button', { name: 'Actions', exact: true })
        .click();
      await this.page
        .getByRole('menuitem', { name: 'View', exact: true })
        .click();
    }
  }
}
