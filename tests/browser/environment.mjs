import process from 'node:process';
import { URL, fileURLToPath } from 'node:url';
import { resolve } from 'node:path';
export const root = fileURLToPath(new URL('../../', import.meta.url));
export const app = resolve(root, 'apps/playground');
export const database = resolve(
  app,
  'storage/framework/testing/browser.sqlite',
);
export const uploads = resolve(app, 'storage/framework/testing/uploads');
export const baseURL = `http://127.0.0.1:${process.env.PLAYGROUND_BROWSER_PORT ?? '8011'}`;
export const environment = {
  ...process.env,
  APP_ENV: 'browser-testing',
  PLAYGROUND_UPLOADS_ROOT: uploads,
  APP_KEY: 'base64:YWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWE=',
  APP_DEBUG: 'false',
  APP_URL: baseURL,
  DB_CONNECTION: 'sqlite',
  DB_DATABASE: database,
  DB_URL: '',
  SESSION_DRIVER: 'database',
  SESSION_COOKIE: 'laraloop_browser',
  CACHE_STORE: 'database',
  QUEUE_CONNECTION: 'sync',
  MAIL_MAILER: 'array',
  BCRYPT_ROUNDS: '4',
  APP_CONFIG_CACHE: resolve(app, 'storage/framework/testing/config.php'),
  APP_ROUTES_CACHE: resolve(app, 'storage/framework/testing/routes.php'),
  APP_SERVICES_CACHE: resolve(app, 'storage/framework/testing/services.php'),
  APP_PACKAGES_CACHE: resolve(app, 'storage/framework/testing/packages.php'),
  VIEW_COMPILED_PATH: resolve(app, 'storage/framework/testing/views'),
};
