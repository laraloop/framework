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

## Isolated upload files (041)

`tests/browser/environment.mjs` sets `PLAYGROUND_UPLOADS_ROOT` to the absolute
`apps/playground/storage/framework/testing/uploads` directory. The `post_media` disk is
private/local. `foundation:database` and `/_browser/environment` report `uploads` alongside
the actual opened SQLite file; the fixture compares both identities and their real paths
before reset. A pre-existing preview must be restarted with this same environment before
upload tests. Keep the Operations worker stopped during resets.

`foundation:database --reset --seeder=FileUploadsSeeder` rechecks the designated DB and disk,
refuses config cache/manual roots/symlink escapes, and cleans only that upload directory
before migrate:fresh and the seeder. On first preparation the command can create this exact
root after checking its existing parent. The browser fixture expects it to exist. Never
clean storage/app or the manual post_media root. PHPUnit uses Storage fake and its isolated
database, with no browser reset.

Run `pnpm exec playwright test --config tests/browser/playwright.config.ts file-image-uploads.spec.ts`
with no pre-existing listener on 8011: the suite owns the temporary server. The command
uses Laravel seeders, real multipart requests and shared Page Objects. The local PNG fixture
`tests/browser/fixtures/wide-cover.png` is deliberately 1601×10 for the server dimension error.
After qualification, restore `PlaygroundDemoSeeder` through the same verified environment,
start `node tests/browser/server.mjs`, and restore the database queue worker on
`laraloop-operations-demo` with `--tries=1 --timeout=60 --sleep=1` and the same browser env.
No manual DB migration, .env edit or public storage symlink is needed.

### Relation Fields scenario

`RelationFieldsSeeder` is allowlisted by `foundation:database --reset --seeder=RelationFieldsSeeder`
and the browser fixture. Use it only with the verified browser-testing environment and
its existing database/upload-root identity checks. `relation-fields.spec.ts` covers eight
journeys: successive remote choices, validation/clear, Dialog, panel discard/save, HasMany
origin, readings/overflow, multipart upload and compact Light/Dark touch emulation.
After qualification restore `PlaygroundDemoSeeder`, server 8011 and the identified Operations
worker. Package PHP tests use their own SQLite databases and Storage fake; the manual DB
and storage are never fixtures. Demo details are in the [resource guide](resources.md#relation-fields-and-readings).

### Related BelongsToMany scenario

`BelongsToManyRelationsSeeder` is allowlisted by the verified reset command and browser
fixture. It supplies 24 candidates, shared/distinct links and an empty parent; it leaves
`RelationFieldsSeeder` unchanged. `belongstomany-relations.spec.ts` covers six journeys:
Related/View, search/cancel/loading, choices across pages, rejected submission, Detach,
and compact Light/Dark keyboard/footer behavior. Regressions reuse the 042, HasMany and
Related suites. Restore `PlaygroundDemoSeeder`, server 8011 and its Operations worker after
qualification, using the same identity checks above.

### HasOne scenario

`HasOneRelationsSeeder` is allowlisted and supplies Avery Profile and Morgan Empty
Profile through Artisan in the verified isolated environment. The five journeys in
`hasone-relations.spec.ts` cover canonical Detail navigation, Create/validation/Cancel,
Edit/validation/Cancel, compact Light/Dark keyboard use, and read-only access. They reuse
ResourceIndexPage, ResourceDetailPage and ResourceFormPage. PHP tests cover the policy,
query and cardinality matrix, including a stale Create and the host unique constraint.
HasMany CRUD, BelongsToMany Attach/Detach and HasMany Associate/Dissociate journeys
qualify the shared Related changes. Restore PlaygroundDemoSeeder, preview 8011 and the
identified Operations worker after tests, using the identity checks above. No manual
migration or reset is part of this scenario.

### Core consolidation and adaptive controls (046)

The existing Table, Form, upload and relation seeders qualify the refactoring; no new
Panel or migration is needed. With Astryx 0.7.8, `resource-ui-integration.spec.ts` checks
cumulative PowerSearch Done/Cancel and the public compact-touch boundary. Tokenizer
journeys use native sheets, wait for focus return after dismissal, and retain the desktop
popover path. Form Dialog tests preserve one draft during resize and reevaluate on reopening.
Table/Related/selection screenshot evidence goes to `test.info().outputPath()`; it must not
replace files in manual storage. Restore the integrated demo and worker as above.
