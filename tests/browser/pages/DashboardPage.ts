import { expect, type Page } from '@playwright/test';
export class DashboardPage {
  constructor(
    readonly page: Page,
    readonly path = '/dashboard-demo',
  ) {}
  goto() {
    return this.page.goto(`${this.path}/dashboard`);
  }
  widget(label: string) {
    return this.page.getByRole('region', { name: label, exact: true });
  }
  period(label: string) {
    return this.widget(label).getByRole('button');
  }
  async choosePeriod(label: string, option: string, keyboard = false) {
    const trigger = this.period(label);
    if (keyboard) await trigger.press('Enter');
    else await trigger.click();
    const item = this.page.getByRole('menuitemradio', {
      name: option,
      exact: true,
    });
    await expect(item).toBeVisible();
    if (keyboard) await item.press('Enter');
    else await item.click();
  }
  async mode(label: 'Light' | 'Dark' | 'Chiaro' | 'Scuro') {
    await this.page
      .getByRole('button', { name: /^(Color mode|Tema)$/, exact: true })
      .click();
    await this.page
      .getByRole('menuitemradio', { name: label, exact: true })
      .click();
  }
  async assertNoOverflow() {
    expect(
      await this.page.evaluate(() => document.documentElement.scrollWidth),
    ).toBeLessThanOrEqual(await this.page.evaluate(() => window.innerWidth));
  }
}
