import type { Page } from '@playwright/test';
export class ActionDialog {
  constructor(readonly page: Page) {}
  get surface() {
    return this.page.getByRole('dialog').or(this.page.getByRole('alertdialog'));
  }
  get title() {
    return this.surface.getByRole('textbox', { name: 'Title', exact: true });
  }
  get date() {
    return this.surface.getByRole('combobox', {
      name: 'Published on',
      exact: true,
    });
  }
  async setDate(value: string) {
    await this.date.fill(value);
    await this.date.press('Tab');
  }
  async submit(label: string) {
    await this.surface
      .getByRole('button', { name: label, exact: true })
      .click();
  }
  async cancel() {
    await this.surface
      .getByRole('button', { name: 'Cancel', exact: true })
      .click();
  }
}
