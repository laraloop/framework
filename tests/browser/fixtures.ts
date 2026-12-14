import {
  test as base,
  expect,
  type Page,
  type Request,
} from '@playwright/test';
import { execFileSync } from 'node:child_process';
import { realpathSync } from 'node:fs';
import { GlobalSearchPalette } from './pages/GlobalSearchPalette';
import { ResourceIndexPage } from './pages/ResourceIndexPage';
import { ResourceFormPage } from './pages/ResourceFormPage';
import { ResourceDetailDialog } from './pages/ResourceDetailDialog';
import { ResourceFormDialog } from './pages/ResourceFormDialog';
import { ResourceDetailPage } from './pages/ResourceDetailPage';
import { app, database, uploads, environment } from './environment.mjs';
type Fixtures = {
  account: string | null;
  seeder:
    | 'PlaygroundDemoSeeder'
    | 'GlobalSearchSeeder'
    | 'OperationsSeeder'
    | 'DatabaseNotificationsSeeder'
    | 'DashboardWidgetsSeeder'
    | 'AccountSettingsSeeder'
    | 'AuthenticationSeeder'
    | 'FoundationSeeder'
    | 'TableQuerySeeder'
    | 'ResourceActionsSeeder'
    | 'ResponsiveShellSeeder'
    | 'DetailRelationsSeeder'
    | 'BelongsToSeeder'
    | 'HasManyActionsSeeder'
    | 'RecordDeletionSeeder'
    | 'RelatedTablesSeeder'
    | 'FileUploadsSeeder'
    | 'RelationFieldsSeeder'
    | 'BelongsToManyRelationsSeeder'
    | 'HasManyAssociationsSeeder'
    | 'HasOneRelationsSeeder';
  seeded: void;
  consumeOperations: () => Promise<string>;
  searchPalette: GlobalSearchPalette;
  indexPage: ResourceIndexPage;
  formPage: ResourceFormPage;
  dialogForm: ResourceFormDialog;
  dialogDetail: ResourceDetailDialog;
  detailPage: ResourceDetailPage;
};
type DatabaseState = {
  environment: string;
  connection: string;
  database: string;
  configCached: boolean;
  uploads: string;
};
function artisan(args: string[]) {
  return execFileSync('php', ['artisan', ...args], {
    cwd: app,
    env: environment,
    encoding: 'utf8',
  });
}
function verify(state: DatabaseState) {
  expect(state.environment).toBe('browser-testing');
  expect(state.connection).toBe('sqlite');
  expect(state.configCached).toBe(false);
  expect(state.uploads).toBe(uploads);
  expect(realpathSync(state.uploads)).toBe(uploads);
  expect(realpathSync(state.database)).toBe(realpathSync(database));
}
export const test = base.extend<Fixtures>({
  account: ['editor', { option: true }],
  seeder: ['FoundationSeeder', { option: true }],
  seeded: [
    async ({ request, seeder }, use) => {
      const cli = JSON.parse(artisan(['foundation:database'])) as DatabaseState;
      const response = await request.get('/_browser/environment');
      expect(response.ok()).toBe(true);
      const http = (await response.json()) as DatabaseState;
      verify(cli);
      verify(http);
      expect(http.database).toBe(cli.database);
      expect(http.uploads).toBe(cli.uploads);
      // The Artisan command independently rechecks the opened DB immediately before reset.
      verify(
        JSON.parse(
          artisan(['foundation:database', '--reset', `--seeder=${seeder}`]),
        ) as DatabaseState,
      );
      await use();
    },
    { auto: true },
  ],
  page: async ({ page, account, seeded }, use) => {
    void seeded;
    if (account === null) {
      await use(page);
      return;
    }
    await page.goto('/login');
    await page
      .getByLabel('Email', { exact: true })
      .fill(`${account}@example.test`);
    await page.getByLabel('Password', { exact: true }).fill('password');
    await page.getByRole('button', { name: 'Sign in', exact: true }).click();
    await expect(page).toHaveURL('/admin/posts');
    await use(page);
  },
  consumeOperations: async ({ request, seeded }, use) => {
    void seeded;
    await use(async () => {
      const cli = JSON.parse(artisan(['foundation:database'])) as DatabaseState;
      const http = (await (
        await request.get('/_browser/environment')
      ).json()) as DatabaseState;
      verify(cli);
      verify(http);
      expect(http.database).toBe(cli.database);
      expect(http.uploads).toBe(cli.uploads);
      // Bounded native worker; execFileSync waits for its exit before a fixture can reset.
      return execFileSync(
        'php',
        [
          'artisan',
          'queue:work',
          'database',
          '--queue=laraloop-operations-demo',
          '--stop-when-empty',
          '--tries=1',
          '--timeout=60',
        ],
        {
          cwd: app,
          env: environment,
          encoding: 'utf8',
          timeout: 90_000,
          killSignal: 'SIGTERM',
        },
      );
    });
  },
  searchPalette: async ({ page }, use) => use(new GlobalSearchPalette(page)),
  indexPage: async ({ page }, use) => use(new ResourceIndexPage(page)),
  formPage: async ({ page }, use) => use(new ResourceFormPage(page)),
  dialogDetail: async ({ page }, use) => use(new ResourceDetailDialog(page)),
  dialogForm: async ({ page }, use) => use(new ResourceFormDialog(page)),
  detailPage: async ({ page }, use) => use(new ResourceDetailPage(page)),
});
export { expect };

export function trackSubmissions(
  page: Page,
  method: 'PATCH' | 'POST',
  pathSuffix: string,
) {
  const requests: Request[] = [];
  page.on('request', (request) => {
    if (
      request.method() === method &&
      new URL(request.url()).pathname.endsWith(pathSuffix)
    )
      requests.push(request);
  });
  return requests;
}
