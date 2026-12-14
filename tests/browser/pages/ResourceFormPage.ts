import { discardAfterCanceledClose } from './nativeSheet';
import { clickAction } from './actionTrigger';
import { expect, type Locator, type Page } from '@playwright/test';
export class ResourceFormPage {
  async expectNativeRejection(
    input: Locator,
    previousDescriptions: string | null,
  ) {
    await expect(input).toHaveAttribute('aria-invalid', 'true');
    await expect(input).toBeEditable();
    const descriptions =
      (await input.getAttribute('aria-describedby'))?.split(/\s+/) ?? [];
    const previous = new Set(previousDescriptions?.split(/\s+/));
    const errors = descriptions.filter((id) => !previous.has(id));
    expect(
      errors.length,
      'The native error must add a visible message',
    ).toBeGreaterThan(0);
    for (const id of errors) {
      const message = this.page.locator(`[id="${id}"]`);
      await expect(message).toBeVisible();
      await expect(message).not.toHaveText('');
    }
  }

  tokenizer(label: string) {
    return this.surface.locator('.astryx-field').filter({
      has: this.page.getByText(label, { exact: true }),
    });
  }
  async addToken(label: string, query: string, option = query) {
    const field = this.tokenizer(label);
    const options = { name: label, exact: true };
    const input = field.getByRole('combobox', options);
    const trigger = field.getByRole('button', options);
    await expect(input.or(trigger)).toBeVisible();
    if (await input.isVisible()) {
      await input.click();
      await input.fill(query);
      await this.page
        .getByRole('option', { name: option, exact: true })
        .click();
    } else {
      await this.openTokenSheet(label);
      await this.searchTokenSheet(label, query);
      const sheet = this.tokenSheet(label);
      if (option.startsWith('Create '))
        await sheet
          .getByRole('button', { name: `Add ${query}`, exact: true })
          .click();
      else
        await sheet
          .getByRole('checkbox', { name: option, exact: true })
          .check();
      await this.saveTokenSheet(label);
    }
  }
  async addRelatedToken(label: string, query: string, option = query) {
    const input = this.tokenizer(label).getByRole('combobox', {
      name: label,
      exact: true,
    });
    if (await input.count()) {
      await input.click();
      await input.fill(query);
      await this.chooseRelation(option);
    } else {
      await this.openTokenSheet(label);
      await this.searchTokenSheet(label, query);
      await this.tokenSheet(label)
        .getByRole('checkbox', { name: option, exact: true })
        .check();
      await this.saveTokenSheet(label);
    }
  }
  async clearTokens(label: string) {
    const remove = this.tokenizer(label).getByRole('button', {
      name: /^Remove /,
    });
    while (await remove.count()) await remove.first().click();
  }
  tokenSheet(label: string) {
    return this.page.getByRole('dialog', { name: label, exact: true });
  }
  async openTokenSheet(label: string) {
    await this.tokenizer(label)
      .getByRole('button', { name: label, exact: true })
      .click();
    await expect(this.tokenSheet(label)).toBeVisible();
  }
  async searchTokenSheet(label: string, query: string) {
    await this.tokenSheet(label)
      .getByRole('textbox', { name: `Search ${label}`, exact: true })
      .fill(query);
  }
  async saveTokenSheet(label: string) {
    await this.tokenSheet(label)
      .getByRole('button', { name: 'Save', exact: true })
      .click();
    await expect(this.tokenSheet(label)).toBeHidden();
    await expect(
      this.tokenizer(label).getByRole('button', { name: label, exact: true }),
    ).toBeFocused();
  }
  async discardTokenSheet(label: string) {
    await discardAfterCanceledClose(this.page, this.tokenSheet(label));
    await expect(this.tokenSheet(label)).toBeHidden();
    await expect(
      this.tokenizer(label).getByRole('button', { name: label, exact: true }),
    ).toBeFocused();
  }
  async removeToken(label: string, token: string) {
    if (
      await this.tokenizer(label)
        .getByRole('button', { name: label, exact: true })
        .count()
    ) {
      await this.openTokenSheet(label);
      await this.searchTokenSheet(label, token);
      await this.tokenSheet(label)
        .getByRole('checkbox', { name: token, exact: true })
        .uncheck();
      await this.saveTokenSheet(label);
      return;
    }
    await this.tokenizer(label)
      .getByRole('button', { name: `Remove ${token}`, exact: true })
      .click();
  }

  temporalDate(label: string) {
    return this.page.getByRole('combobox', { name: label, exact: true });
  }
  temporalTime(label: string) {
    return this.page
      .getByRole('textbox', { name: label, exact: true })
      .or(this.page.getByRole('combobox', { name: label, exact: true }));
  }
  async setTemporalDate(label: string, value: string) {
    const input = this.temporalDate(label);
    await input.fill(value);
    await input.press('Tab');
  }
  async setTime(label: string, value: string) {
    const input = this.temporalTime(label);
    await input.fill(value);
    await input.press('Tab');
  }
  async clearTemporal(label: string) {
    await this.page
      .getByRole('button', { name: `Clear ${label}`, exact: true })
      .click();
  }
  multiple(label: string) {
    return this.page.getByRole('combobox', { name: label, exact: true });
  }
  async toggleMultiple(label: string, options: string[]) {
    const input = this.multiple(label);
    await input.click();
    for (const option of options) {
      await this.page
        .getByRole('option', { name: option, exact: true })
        .click();
    }
    await input.press('Escape');
  }
  choices(label: string) {
    return this.page.getByRole('group', { name: label, exact: true });
  }
  async setChoice(group: string, option: string, selected: boolean) {
    await this.choices(group)
      .getByRole('checkbox', { name: option, exact: true })
      .setChecked(selected);
  }
  number(label: string) {
    return this.page.getByRole('spinbutton', { name: label, exact: true });
  }
  fileField(label: string) {
    return this.surface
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
  async cancel() {
    await this.page.getByRole('link', { name: 'Cancel', exact: true }).click();
  }

  tab(label: string) {
    return this.page.getByRole('tab', { name: new RegExp(`^${label}(?::|$)`) });
  }
  async openTab(label: string) {
    await this.tab(label).click();
  }
  get surface() {
    return this.page.locator('form[novalidate][id]');
  }
  get cards() {
    return this.surface.locator('.astryx-card');
  }
  async showLabelTooltip(label: string) {
    await this.surface
      .getByRole('button', { name: `About ${label}`, exact: true })
      .click();
  }
  relationInput(label: string) {
    return this.page.getByRole('combobox', { name: label, exact: true });
  }
  async searchRelation(label: string, query: string) {
    const input = this.relationInput(label);
    const token = input.locator('..').getByRole('button');
    if (await token.count()) {
      const currentLabel = await token.innerText();
      await token.click();
      // Native token editing fills the input on the next animation frame.
      await expect(input).toHaveValue(currentLabel);
    }
    await input.fill(query);
  }
  relationOption(title: string) {
    return this.page
      .getByRole('option')
      .filter({ has: this.page.getByText(title, { exact: true }) });
  }
  async chooseRelation(title: string) {
    await this.relationOption(title).click();
  }
  async clearRelation(label: string) {
    await this.surface
      .locator('.astryx-field')
      .filter({ has: this.relationInput(label) })
      .getByRole('button', { name: 'Clear selection', exact: true })
      .click();
  }
  get status() {
    return this.page.getByRole('combobox', { name: 'Status', exact: true });
  }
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
    await clickAction(this.page, header, 'View', 'Actions', true);
  }
}
