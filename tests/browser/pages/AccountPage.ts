import { expect, type Page, type Locator } from '@playwright/test';

export class AccountPage {
  readonly profile: Locator;
  readonly password: Locator;
  readonly language: Locator;
  readonly work: Locator;

  constructor(
    readonly page: Page,
    readonly path = '/account-custom',
  ) {
    this.work = page.getByRole('form', { name: /^(Work|Lavoro)$/ });
    this.profile = page.getByRole('form', {
      name: /^(Edit profile|Modifica profilo)$/,
    });
    this.password = page.getByRole('form', {
      name: /^(Change password|Cambia password)$/,
    });
    this.language = page.getByRole('form', {
      name: /^(Language|Lingua)$/,
    });
  }

  goto() {
    return this.page.goto(`${this.path}/account`);
  }
  async openForm(form: 'profile' | 'password' | 'language' | 'work') {
    const labels = {
      profile: /^(Edit profile|Modifica profilo)$/,
      password: /^(Change password|Cambia password)$/,
      language: /^(Language|Lingua)$/,
      work: /^(Work|Lavoro)$/,
    };
    await this.page
      .getByRole('link', { name: labels[form], exact: true })
      .click();
    await expect(this.page).toHaveURL(`${this.path}/account/${form}`);
  }
  async save(form: Locator) {
    const button = form.getByRole('button', {
      name: /^(Save|Salva|Save profile|Update password|Save language|Salva profilo|Aggiorna password|Salva lingua)$/,
    });
    await button.click();
    await expect(button).toBeEnabled();
  }
  async personal() {
    await this.profile
      .getByRole('tab', { name: /^(Personal details|Dati personali)/ })
      .click();
  }
  async contact() {
    await this.profile
      .getByRole('tab', { name: /^(Contact|Contatti)/ })
      .click();
  }
  async fillPassword(
    current: string,
    password: string,
    confirmation = password,
  ) {
    if (!(await this.password.isVisible())) await this.openForm('password');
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
    if (!(await this.language.isVisible())) await this.openForm('language');
    await this.language.getByRole('combobox').click();
    await this.page.getByRole('option', { name: label, exact: true }).click();
  }
}
