import type { Page } from '@playwright/test';
export class ResourcePanel {
  number(label: string) {
    return this.root.getByRole('spinbutton', { name: label, exact: true });
  }
  constructor(readonly page: Page) {}
  get root() {
    return this.page.getByRole('region', { name: 'Record panel', exact: true });
  }
  field(label: string) {
    return this.root.getByRole('textbox', { name: label, exact: true });
  }
  get saveButton() {
    return this.root.getByRole('button', { name: 'Save', exact: true });
  }
  get cancelButton() {
    return this.root.getByRole('button', { name: 'Cancel', exact: true });
  }
  async close() {
    await this.root
      .getByRole('button', { name: /^(Close|Cancel)$/ })
      .first()
      .click();
  }
  async continueEditing() {
    await this.page
      .getByRole('alertdialog')
      .getByRole('button', { name: 'Continue editing', exact: true })
      .click();
  }
  async discard() {
    await this.page
      .getByRole('alertdialog')
      .getByRole('button', { name: 'Discard changes', exact: true })
      .click();
  }
}
