import { expect, type Page, type Locator } from '@playwright/test';

export class AccountPage {
  readonly profile: Locator;
  readonly password: Locator;
  readonly language: Locator;

  constructor(
    readonly page: Page,
    readonly path = '/account-custom',
  ) {
    this.profile = page.getByRole('form', { name: /^(Profile|Profilo)$/ });
    this.password = page.getByRole('form', { name: 'Password', exact: true });
    this.language = page.getByRole('form', { name: /^(Language|Lingua)$/ });
  }

  goto() {
    return this.page.goto(`${this.path}/account`);
  }
  async save(form: Locator) {
    const button = form.getByRole('button', {
      name: /^(Save|Salva(?: modifiche)?)$/,
    });
    await button.click();
    await expect(button).toBeEnabled();
  }
  async personal() {
    await this.profile
      .getByRole('tab', { name: /^(Personal details|Dati personali)/ })
      .click();
  }
  async work() {
    await this.profile.getByRole('tab', { name: /^(Work|Lavoro)/ }).click();
  }
  async fillPassword(
    current: string,
    password: string,
    confirmation = password,
  ) {
    await this.password
      .getByLabel(/^(Current password|Password attuale)$/, { exact: true })
      .fill(current);
    await this.password
      .getByLabel(/^(New password|Nuova password)$/, { exact: true })
      .fill(password);
    await this.password
      .getByLabel(/^(Confirm password|Conferma password)$/, { exact: true })
      .fill(confirmation);
  }
  async chooseLanguage(label: 'English' | 'Italiano') {
    await this.language.scrollIntoViewIfNeeded();
    await this.language.getByRole('combobox').click();
    await this.page.getByRole('option', { name: label, exact: true }).click();
  }
}
