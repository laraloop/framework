import { expect, type Page } from '@playwright/test';
export class NotificationsDrawer {
  constructor(readonly page: Page) {}
  get trigger() {
    return this.page.getByRole('button', {
      name: /^Notifications(?:, \d+ unread)?$/,
    });
  }
  get surface() {
    return this.page.getByRole('dialog', {
      name: 'Notifications',
      exact: true,
    });
  }
  get actions() {
    return this.surface.getByRole('button', { name: /^Actions for / });
  }
  get list() {
    return this.surface.getByRole('list');
  }
  async open() {
    await this.trigger.click();
    await expect(this.surface).toBeVisible();
  }
  async close() {
    await this.surface
      .getByRole('button', { name: 'Close notifications', exact: true })
      .click();
    await expect(this.surface).not.toBeVisible();
  }
  async filter(label: 'All' | 'Unread') {
    await this.surface
      .getByRole('button', { name: label, exact: true })
      .click();
  }
  async more() {
    await this.surface
      .getByRole('button', { name: 'Load more', exact: true })
      .click();
  }
  async command(
    message: string,
    command: 'Mark as read' | 'Mark as unread' | 'Dismiss',
  ) {
    await this.surface
      .getByRole('button', { name: `Actions for ${message}`, exact: true })
      .click();
    await this.page
      .getByRole('menuitem', { name: command, exact: true })
      .or(this.page.getByRole('button', { name: command, exact: true }))
      .click();
  }
  async follow(message: string) {
    await this.surface
      .getByRole('button')
      .filter({ has: this.page.getByText(message, { exact: true }) })
      .click();
  }
  async backFromOperation() {
    await this.surface
      .getByRole('button', { name: 'Back to notifications', exact: true })
      .click();
    await expect(
      this.surface.getByRole('heading', { name: 'Notifications', exact: true }),
    ).toBeVisible();
  }
  async expectOperation(title: string, status: 'Completed' | 'Failed') {
    await expect(
      this.surface.getByRole('heading', { name: title, exact: true }),
    ).toBeVisible();
    await expect(this.surface.getByText(status, { exact: true })).toBeVisible();
    await expect(
      this.surface.getByText('Finished', { exact: true }),
    ).toBeVisible();
    await expect(
      this.surface.getByText('Processed', { exact: true }),
    ).toHaveCount(0);
  }
  async readAll() {
    await this.surface
      .getByRole('button', { name: 'Mark all as read', exact: true })
      .click();
  }
}
