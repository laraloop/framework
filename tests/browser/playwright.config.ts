import { defineConfig } from '@playwright/test';
export default defineConfig({
  testDir: '.',
  testMatch: [
    'foundation.spec.ts',
    'form-layouts.spec.ts',
    'belongs-to.spec.ts',
    'detail-relations.spec.ts',
    'table-query.spec.ts',
    'resource-actions.spec.ts',
    'ui-consolidation.spec.ts',
    'resource-index-ui.spec.ts',
    'responsive-shell.spec.ts',
  ],
  fullyParallel: false,
  workers: 1,
  retries: 0,
  timeout: 30000,
  reporter: 'list',
  outputDir: '../../test-results',
  use: {
    baseURL: 'http://127.0.0.1:8011',
    browserName: 'chromium',
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
  },
  webServer: {
    command: 'node tests/browser/server.mjs',
    cwd: '../..',
    url: 'http://127.0.0.1:8011/_browser/environment',
    reuseExistingServer: false,
    timeout: 30000,
  },
});
