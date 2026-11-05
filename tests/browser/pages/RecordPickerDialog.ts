import { expect, type Page } from '@playwright/test';
export class RecordPickerDialog {
  constructor(
    readonly page: Page,
    readonly title = 'Attach',
    readonly sortColumn = 'Name',
  ) {}
  get surface() {
    return this.page
      .getByRole('dialog', { name: this.title, exact: true })
      .or(
        this.page.getByRole('alertdialog', { name: this.title, exact: true }),
      );
  }
  get rows() {
    return this.surface.locator('tbody tr');
  }
  get confirm() {
    return this.surface.getByRole('button', { name: this.title, exact: true });
  }
  get summary() {
    return this.surface.getByRole('status').filter({ hasText: /\d+ selected/ });
  }
  row(name: string) {
    return this.rows.filter({
      has: this.page.getByRole('cell', { name, exact: true }),
    });
  }
  async open() {
    await this.page
      .getByRole('button', { name: this.title, exact: true })
      .click();
    await expect(this.surface.getByRole('table')).toBeVisible();
  }
  async select(name: string, selected = true) {
    await this.row(name).getByRole('checkbox').setChecked(selected);
  }
  async search(value: string) {
    const response = this.page.waitForResponse((r) =>
      r.url().includes('/candidates?'),
    );
    const input = this.surface.getByRole('textbox', {
      name: 'Search',
      exact: true,
    });
    await input.fill(value);
    if (value) await input.press('Enter');
    await response;
  }
  async next() {
    const response = this.page.waitForResponse((r) =>
      r.url().includes('/candidates?'),
    );
    await this.surface
      .getByRole('button', { name: 'Go to next page', exact: true })
      .click();
    await response;
  }
  async sort() {
    const response = this.page.waitForResponse((r) =>
      r.url().includes('/candidates?'),
    );
    await this.surface
      .getByRole('button', { name: new RegExp(`^Sort by ${this.sortColumn}`) })
      .click();
    await response;
  }
  async pageSize(size: number) {
    await this.surface
      .getByRole('button', { name: 'Rows per page', exact: true })
      .click();
    const response = this.page.waitForResponse((r) =>
      r.url().includes('/candidates?'),
    );
    await this.page
      .getByRole('menuitemradio', { name: String(size), exact: true })
      .click();
    await response;
  }
  async cancel() {
    await this.surface
      .getByRole('button', { name: 'Cancel', exact: true })
      .click();
    await expect(this.surface).toHaveCount(0);
  }
  async submit() {
    await this.confirm.click();
    await expect(this.surface).toHaveCount(0);
  }
}
