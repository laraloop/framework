# Isolated tests and demo data

[Development](development.md) · [Panel map](panels.md)

The browser database is `apps/playground/storage/framework/testing/browser.sqlite`.
Use `tests/browser/environment.mjs`; never copy its settings into the manual `.env`.
Before every reset, compare `foundation:database` with `/_browser/environment`:
both must report `browser-testing`, SQLite, the same real file and no cached config.
The Artisan command independently verifies the opened file and rejects symlinks or another DB.
Stop only the identified demo Operations worker before tests; restore it afterward.
Do not run concurrent journeys against this shared database.

`PlaygroundDemoSeeder` is the integrated, disposable review scenario: Foundation users once,
posts across current and previous Widget periods, descriptions for Operations, populated and
empty relations, attachments, active/deleted notes, read/unread database notifications and
Account company/locale. It creates no queued jobs or fake Operation results. All demo Panels
share this dataset; switching Panels never resets or seeds anything.

Start the isolated server with `node tests/browser/server.mjs` when 8011 is free. With an
explicitly authorized reset, this command verifies CLI and HTTP before restoring the demo:

```sh
node --input-type=module <<'JS'
import { execFileSync } from 'node:child_process';
import { realpathSync } from 'node:fs';
import { app, database, environment, baseURL } from './tests/browser/environment.mjs';
const artisan = args => execFileSync('php', ['artisan', ...args], {
  cwd: app, env: environment, encoding: 'utf8',
});
const cli = JSON.parse(artisan(['foundation:database']));
const response = await fetch(baseURL + '/_browser/environment');
if (!response.ok) throw Error('Preview unavailable');
const http = await response.json();
for (const state of [cli, http]) {
  if (state.environment !== 'browser-testing' || state.connection !== 'sqlite' ||
      state.configCached || realpathSync(state.database) !== realpathSync(database)) {
    throw Error('Unsafe database');
  }
}
if (cli.database !== http.database) throw Error('CLI/HTTP mismatch');
console.log(artisan(['foundation:database', '--reset', '--seeder=PlaygroundDemoSeeder']));
JS
```

Existing scenario seeders remain dedicated fixtures with their original assertions. Do not
replace them with the integrated demo in tests that depend on precise counts or timestamps.
`playground-navigation.spec.ts` alone exercises the integrated dataset. Language fixtures
are available only in `testing` and `browser-testing`; `BrowserPanel` only in the latter.
After qualification, restore PlaygroundDemoSeeder and the controlled worker documented in
[Queued Actions](panels.md#queued-actions-demo). Preserve manual data, `.env` and port 8000.

## Tests and quality

```sh
composer --working-dir=packages/laraloop test
composer --working-dir=apps/playground test
pnpm test:ts
pnpm build
pnpm quality:check
PLAYWRIGHT_SKIP_BROWSER_GC=1 pnpm exec playwright install chromium
pnpm test:browser
pnpm test:consumer
```

PHPUnit overrides inherited database settings through its native `server` entries, so Laravel
uses SQLite in memory even when the parent process exports a database URL. The test base class
refuses cached configuration before `RefreshDatabase` runs; it does not clear or rewrite a host
cache. A subprocess regression checks that an external disposable SQLite file remains intact.
Playwright runs one worker on port 8011 with a dedicated file
`storage/framework/testing/browser.sqlite`, fresh contexts, Laravel migrations/factories/seeder,
database sessions/cache, and separate Laravel cache paths. It never uses the manual database.
CLI and HTTP must agree on the actual SQLite file before each reset; Artisan independently
checks environment, connection, canonical file location and config-cache state before
`migrate:fresh`. Symlinks outside the designated location and external files are refused.
The browser-only diagnostics route is unavailable in manual mode.

The suite builds a route cache and runs against compiled assets with Vite stopped. It refuses
an existing Vite hot file or reused server. Failure traces are in ignored `test-results/`;
a passing mobile screenshot is in ignored `storage/app/foundation-mobile.png`.

The consumer check uses a temporary directory, installs the packed frontend with its peers,
and runs TypeScript/Vite. It does not publish anything. See the
[developer report](../../../specs/001-foundation/review.md) for evidence and environment limits.
