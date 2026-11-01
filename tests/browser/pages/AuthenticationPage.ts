import { AppShell } from './AppShell';
import type { Page } from '@playwright/test';

export class AuthenticationPage {
  readonly email;
  readonly password;
  readonly submit;
  constructor(
    readonly page: Page,
    readonly panel: '/auth' | '/auth-it' = '/auth',
  ) {
    this.email = page.getByLabel('Email', { exact: true });
    this.password = page.getByLabel('Password', { exact: true });
    this.submit = page.getByRole('button', {
      name: panel === '/auth-it' ? 'Accedi' : 'Sign in',
      exact: true,
    });
  }
  gotoLogin() {
    return this.page.goto(`${this.panel}/login`);
  }
  async signIn(email = 'editor@example.test', password = 'password') {
    await this.email.fill(email);
    await this.password.fill(password);
    await this.password.press('Enter');
  }
  async requestReset(email: string) {
    await this.page.goto(`${this.panel}/forgot-password`);
    await this.email.fill(email);
    await this.page
      .getByRole('button', {
        name:
          this.panel === '/auth-it'
            ? 'Invia link di recupero'
            : 'Send reset link',
        exact: true,
      })
      .click();
  }
  gotoReset(token = 'authentication-demo-token') {
    return this.page.goto(
      `${this.panel}/reset-password/${token}?email=editor%40example.test`,
    );
  }
  async resetPassword(password: string, confirmation = password) {
    await this.page
      .getByLabel(
        this.panel === '/auth-it' ? 'Nuova password' : 'New password',
        { exact: true },
      )
      .fill(password);
    await this.page
      .getByLabel(
        this.panel === '/auth-it' ? 'Conferma password' : 'Confirm password',
        { exact: true },
      )
      .fill(confirmation);
    await this.page
      .getByRole('button', {
        name:
          this.panel === '/auth-it' ? 'Reimposta password' : 'Reset password',
        exact: true,
      })
      .click();
  }
  validationMessage(message: string) {
    return this.page.locator('form').getByText(message, { exact: true });
  }
  signOut() {
    return new AppShell(this.page).signOut();
  }
}
