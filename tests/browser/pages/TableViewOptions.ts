import { expect, type Page } from '@playwright/test';

export class TableViewOptions {
  constructor(readonly page: Page) {}
  get surface() {
    return this.page.getByRole('dialog', { name: 'View options', exact: true });
  }
  async open() {
    const trigger = this.page.getByRole('button', {
      name: 'View options',
      exact: true,
    });
    await trigger.scrollIntoViewIfNeeded();
    await trigger.press('Enter');
    await expect(this.surface).toBeVisible();
  }
  async section(label: string) {
    await this.surface.getByRole('tab', { name: label, exact: true }).click();
  }
  column(label: string) {
    return this.surface.getByRole('checkbox', { name: label, exact: true });
  }
  async visible(label: string, value: boolean) {
    await this.section('Columns');
    await this.column(label).setChecked(value);
  }
  async move(label: string, direction: 'up' | 'down') {
    await this.surface
      .getByRole('button', { name: `Move ${label} ${direction}`, exact: true })
      .press('Enter');
  }
  async density(label: string) {
    await this.section('Density');
    await this.surface.getByRole('radio', { name: label, exact: true }).check();
  }
  async sticky(edge: 'Start' | 'End', value: boolean) {
    await this.section('Sticky columns');
    await this.column(`${edge} column`).setChecked(value);
  }
  async close() {
    // Astryx gives an open tooltip the first Escape before the containing popover.
    const tooltip = this.page.getByRole('tooltip');
    if (await tooltip.isVisible()) {
      await this.page.keyboard.press('Escape');
      await expect(tooltip).toBeHidden();
    }
    await this.page.keyboard.press('Escape');
    await expect(this.surface).toBeHidden();
  }
}
