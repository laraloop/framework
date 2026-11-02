import { expect, type Page, type Locator } from '@playwright/test';

export class AccountPage {
  readonly profile: Locator;
  readonly password: Locator;
  readonly language: Locator;

  constructor(
    readonly page: Page,
    readonly path = '/account-custom',
  ) {
    this.profile = page.getByRole('form', {
      name: /^(Edit profile|Modifica profilo)$/,
      includeHidden: true,
    });
    this.password = page.getByRole('form', {
      name: /^(Change password|Cambia password)$/,
      includeHidden: true,
    });
    this.language = page.getByRole('form', {
      name: /^(Language|Lingua)$/,
      includeHidden: true,
    });
  }

  goto() {
    return this.page.goto(`${this.path}/account`);
  }
  async category(category: 'profile' | 'password' | 'language') {
    const labels = {
      profile: /^(Profile|Profilo)$/,
      password: /^(Security|Sicurezza)$/,
      language: /^(Preferences|Preferenze)$/,
    };
    await this.page
      .getByRole('tab', { name: labels[category], exact: true })
      .click();
  }
  async save(form: Locator) {
    await this.category(
      form === this.profile
        ? 'profile'
        : form === this.password
          ? 'password'
          : 'language',
    );
    const button = form.getByRole('button', {
      name: /^(Save profile|Update password|Save language|Salva profilo|Aggiorna password|Salva lingua)$/,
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
    await this.category('password');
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
    await this.category('language');
    await this.language.getByRole('combobox').click();
    await this.page.getByRole('option', { name: label, exact: true }).click();
  }
}
