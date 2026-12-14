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
    // Escape dismisses the active keyboard hint or tooltip before its popover.
    const hint = this.surface.getByText('to navigate', { exact: true });
    const tooltip = this.page.getByRole('tooltip');
    if (!(await this.surface.locator('[role=tab]:focus').count()))
      await expect(hint).toBeHidden();
    for (const layer of [hint, tooltip]) {
      if (await layer.isVisible()) {
        await this.page.keyboard.press('Escape');
        await expect(layer).toBeHidden();
        await expect(this.surface).toBeVisible();
      }
    }
    await this.page.keyboard.press('Escape');
    await expect(this.surface).toBeHidden();
  }
}
