import { ResourceTableControls } from './ResourceTableControls';
import type { Page } from '@playwright/test';
export class ResourceIndexPage extends ResourceTableControls {
  constructor(
    page: Page,
    readonly path = '/admin/posts',
  ) {
    super(page);
  }
  get emptyState() {
    return this.page
      .getByRole('status')
      .filter({ has: this.page.getByRole('heading') });
  }
  async resetCriteria() {
    await this.emptyState
      .getByRole('button', { name: 'Reset criteria', exact: true })
      .click();
    await this.page.waitForURL(this.path);
  }
  get headerActions() {
    return this.page.getByRole('group', { name: 'Page actions', exact: true });
  }
  async collapseSidebar() {
    await this.page
      .getByRole('button', { name: 'Collapse sidebar', exact: true })
      .press('Enter');
  }
  async navigate(label: string) {
    await this.page.getByRole('link', { name: label, exact: true }).click();
  }

  async action(label: string, title?: string) {
    if (!title) await this.page.waitForURL((url) => url.pathname === this.path);
    const scope = title ? this.row(title) : this.headerActions.or(this.toolbar);
    const trigger = scope
      .getByRole('button', { name: label, exact: true })
      .or(scope.getByRole('link', { name: label, exact: true }));
    if (await trigger.isVisible()) await trigger.click();
    else {
      await scope
        .getByRole('button', {
          name: title ? 'More actions' : 'More',
          exact: true,
        })
        .click();
      await this.page
        .getByRole('menuitem', { name: label, exact: true })
        .click();
    }
  }
  async goto() {
    await this.page.goto(this.path);
  }
  async create() {
    await this.action('Create');
  }
  get main() {
    return this.page.getByRole('main');
  }
}
