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
    return this.widget(label).getByRole('button', {
      name: new RegExp(`^${label}: `),
    });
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
    if (keyboard) {
      const options = await this.page
        .getByRole('menuitemradio')
        .allTextContents();
      const index = options.indexOf(option);
      expect(index).toBeGreaterThanOrEqual(0);
      await this.page.keyboard.press('Home');
      for (let i = 0; i < index; i++)
        await this.page.keyboard.press('ArrowDown');
      await expect(item).toBeFocused();
      await this.page.keyboard.press('Enter');
    } else await item.click();
  }
  legend(label: string) {
    return this.widget(label).getByRole('listitem');
  }
  table(label: string) {
    return this.widget(label).getByRole('table', { name: label, exact: true });
  }
  async chartTooltip(label: string) {
    const chart = this.widget(label).getByRole('application');
    await chart.scrollIntoViewIfNeeded();
    await this.page.mouse.move(0, 0);
    await chart.focus();
    await chart.press('ArrowRight');
    return this.widget(label).getByRole('tooltip');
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
