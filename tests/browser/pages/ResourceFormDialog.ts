import type { Page } from '@playwright/test';

export class ResourceFormDialog {
  number(label: string) {
    return this.root.getByRole('spinbutton', { name: label, exact: true });
  }
  fileField(label: string) {
    return this.root
      .locator('.astryx-field')
      .filter({ has: this.page.locator('input[type="file"]') })
      .filter({
        has: this.page.getByText(label, { exact: true }),
      })
      .first();
  }
  async chooseFile(
    label: string,
    file: { name: string; mimeType: string; buffer: Buffer },
  ) {
    await this.fileField(label)
      .locator('input[type="file"]')
      .setInputFiles(file);
  }
  constructor(readonly page: Page) {}
  get root() {
    return this.page.getByRole('dialog').or(this.page.getByRole('alertdialog'));
  }
  get closeButton() {
    return this.root.getByRole('button', { name: 'Close', exact: true });
  }
  get banner() {
    return this.root.locator('.astryx-banner');
  }
  get sheet() {
    return this.root.locator('.astryx-bottom-sheet');
  }
  get saveButton() {
    return this.root.getByRole('button', { name: 'Save', exact: true });
  }
  get cancelButton() {
    return this.root.getByRole('button', { name: 'Cancel', exact: true });
  }
  field(label: string) {
    return this.root.getByRole('textbox', { name: label, exact: true });
  }
  tab(label: string) {
    return this.root.getByRole('tab', { name: new RegExp(`^${label}(?::|$)`) });
  }
  async openTab(label: string) {
    await this.tab(label).click();
  }
  async fill(label: string, value: string) {
    await this.field(label).fill(value);
  }
  async save() {
    await this.saveButton.click();
  }
  async cancel() {
    await this.cancelButton.click();
  }
}
