import { expect, type Page } from '@playwright/test';
export class AppShell {
  constructor(readonly page: Page) {}
  get sidebar() {
    return this.page
      .getByRole('navigation', { name: 'Resources', exact: true })
      .or(this.page.getByRole('dialog', { name: 'Navigation', exact: true }));
  }
  panelTrigger(label: string) {
    return this.page
      .getByRole('navigation', { name: label, exact: true })
      .getByRole('button', { name: `${label}, Open menu`, exact: true });
  }
  panelOption(label: string) {
    return this.page.getByRole('menuitem', { name: label, exact: true });
  }
  async panelMenu(label: string) {
    await this.panelTrigger(label).press('Enter');
  }
  async switchPanel(from: string, to: string) {
    await this.panelMenu(from);
    await this.panelOption(to).click();
  }
  async navigate(label: string) {
    await this.sidebar.getByRole('link', { name: label, exact: true }).click();
  }
  get resize() {
    return this.page.getByRole('separator', {
      name: 'Resize sidebar',
      exact: true,
    });
  }
  get colorMode() {
    return this.page.getByRole('button', {
      name: /^(Color mode|Tema)$/,
      exact: true,
    });
  }
  modeOption(label: string) {
    return this.page
      .getByRole('menuitem', {
        name: new RegExp(`^${label}( Selected| Selezionato)?$`),
      })
      .or(
        this.page
          .getByRole('dialog', { name: /^(Color mode|Tema)$/ })
          .getByRole('button', { name: label, exact: true }),
      );
  }
  async mode(label: 'Light' | 'Dark' | 'System' | 'Chiaro' | 'Scuro') {
    await this.colorMode.click();
    await this.modeOption(label).click();
  }
  async assertMode(label: string) {
    await this.colorMode.click();
    const selected = this.page.getByRole('img', {
      name: /^(Selected|Selezionato)$/,
    });
    await expect(
      this.page
        .getByRole('menuitem', {
          name: new RegExp(`^${label}( Selected| Selezionato)?$`),
        })
        .getByRole('img', { name: /^(Selected|Selezionato)$/ })
        .or(
          this.page
            .getByRole('listitem')
            .filter({
              has: this.page.getByRole('button', { name: label, exact: true }),
            })
            .getByRole('img', { name: /^(Selected|Selezionato)$/ }),
        ),
    ).toBeVisible();
    await expect(selected).toBeVisible();
    await this.page
      .getByRole('menu', { name: /^(Color mode|Tema)$/ })
      .or(this.page.getByRole('dialog', { name: /^(Color mode|Tema)$/ }))
      .press('Escape');
  }
  async account() {
    await this.page
      .getByRole('button', { name: 'Account', exact: true })
      .click();
    await this.page
      .getByRole('menuitem', { name: 'Account', exact: true })
      .or(
        this.page
          .getByRole('dialog', { name: 'Account', exact: true })
          .getByRole('link', { name: 'Account', exact: true }),
      )
      .click();
  }
  async signOut() {
    const account = this.page.getByRole('button', {
      name: 'Account',
      exact: true,
    });
    if (await account.count()) {
      await account.click();
      await this.page
        .getByRole('menuitem', { name: /^(Sign out|Esci)$/ })
        .or(this.page.getByRole('button', { name: /^(Sign out|Esci)$/ }))
        .click();
    } else
      await this.page
        .getByRole('button', { name: /^(Sign out|Esci)$/ })
        .click();
  }
  async collapse() {
    await this.page
      .getByRole('button', { name: 'Collapse sidebar', exact: true })
      .press('Enter');
  }
  async expand() {
    await this.page
      .getByRole('button', { name: 'Expand sidebar', exact: true })
      .press('Enter');
  }
  async openNavigation() {
    await this.page
      .getByRole('button', { name: 'Open navigation', exact: true })
      .click();
  }
}
