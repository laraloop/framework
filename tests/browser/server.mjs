import process from 'node:process';
import { mkdirSync, openSync, closeSync, existsSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { spawn, execFileSync } from 'node:child_process';
import { app, database, environment } from './environment.mjs';
mkdirSync(dirname(database), { recursive: true });
mkdirSync(environment.VIEW_COMPILED_PATH, { recursive: true });
if (!existsSync(database)) closeSync(openSync(database, 'wx'));
if (existsSync(resolve(app, 'public/hot')))
  throw new Error('Stop Vite before the compiled-assets browser suite.');
execFileSync('php', ['artisan', 'route:cache'], {
  cwd: app,
  env: environment,
  stdio: 'inherit',
});
const server = spawn(
  'php',
  ['artisan', 'serve', '--host=127.0.0.1', '--port=8011', '--no-reload'],
  { cwd: app, env: environment, stdio: 'inherit' },
);
for (const signal of ['SIGINT', 'SIGTERM'])
  process.on(signal, () => server.kill(signal));
server.on('exit', (code) => process.exit(code ?? 0));
