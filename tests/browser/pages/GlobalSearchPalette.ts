import { expect, type Page } from '@playwright/test';

export class GlobalSearchPalette {
  constructor(readonly page: Page) {}
  get trigger() {
    return this.page.getByRole('button', { name: 'Search', exact: true });
  }
  get dialog() {
    return this.page.getByRole('dialog', { name: 'Search', exact: true });
  }
  get input() {
    return this.dialog.getByRole('combobox');
  }
  get options() {
    return this.dialog.getByRole('option');
  }
  async open() {
    await this.trigger.click();
    await expect(this.input).toBeFocused();
  }
  async search(text: string) {
    await this.input.fill(text);
  }
  async choose(label: string) {
    await this.options
      .filter({ has: this.page.getByText(label, { exact: true }) })
      .click();
  }
  async close() {
    await this.input.press('Escape');
    await expect(this.dialog).toBeHidden();
  }
}
