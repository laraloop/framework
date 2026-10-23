# Laraloop Playground

A real Laravel host for the Foundation, with SQLite posts, session authentication and policies.
Use synthetic local data only. All commands below run from the monorepo root.

## Requirements and installation

PHP 8.3 with SQLite/PDO, Composer 2, Node 24.22.1 and pnpm 12.15.0 are required.
The Composer locks target PHP 8.3.33; `composer check-platform-reqs` verifies the running PHP.
Use your normal Node installation method. Corepack is not assumed: if pnpm is absent,
`npm install --global pnpm@12.15.0` installs it into the active Node environment.

```sh
composer --working-dir=packages/laraloop install
composer --working-dir=apps/playground install
pnpm install --frozen-lockfile
pnpm build
```

Composer links the PHP package through a path repository with a local development version `0.1.0`.
The frontend uses pnpm workspace resolution of compiled exports. Astryx/Neutral assets are prepared;
there is no `astryx init` step. Only esbuild's dependency build script is enabled in pnpm.

Create `.env` only if absent:

```sh
[ -f apps/playground/.env ] || cp apps/playground/.env.example apps/playground/.env
```

If the file has no `APP_KEY`, generate a local key with `php apps/playground/artisan key:generate`.
Create a new empty `apps/playground/database/manual.sqlite` without replacing an existing file,
and set `DB_DATABASE` in `.env` to its **absolute path**. Keep `APP_ENV=local`, `DB_CONNECTION=sqlite`,
`SESSION_DRIVER=file`, `CACHE_STORE=file` and `QUEUE_CONNECTION=sync` for manual use.
Check the actual opened database before migrating:

```sh
php apps/playground/artisan foundation:database
```

The JSON must identify `local`, `sqlite`, the intended manual file, and `configCached: false`.
Only for a new, verified database:

```sh
php apps/playground/artisan migrate
php apps/playground/artisan db:seed --class=FoundationSeeder
```

The seeder creates users and posts; it is not an idempotent repair command. Do not rerun it to
reset an existing preview. Preserve existing manual data.

## Start and explore

```sh
php apps/playground/artisan serve --host=127.0.0.1 --port=8000
```

Open [the post index](http://127.0.0.1:8000/admin/posts). The host redirects guests to login.
All seeded accounts below use the synthetic password `password`:

| Email                      | Scenario                                     |
| -------------------------- | -------------------------------------------- |
| `editor@example.test`      | 25 owned posts; list, create, view and edit. |
| `reader@example.test`      | One owned post; view only.                   |
| `blocked@example.test`     | Panel access denied.                         |
| `no-resource@example.test` | Resource access denied.                      |
| `empty@example.test`       | Empty list and permission to create.         |

1. Follow **View** and **Edit**, and use the paginator.
2. Create with an empty title to see Laravel's error and preserved values. Then save a valid post.
3. Change Featured from true to false, clear Published on, save and reload the Detail.
4. Use **Extended posts** to try the same model with a locally registered TextArea field.
5. Visit [the separate host page](http://127.0.0.1:8000/host) to sign out or return to administration.
   This crosses frontends using a full document load.

The manual preview uses compiled assets with Vite stopped. Rebuild with `pnpm build` after changes.

## Development watchers

After the initial build, run each command in a separate terminal:

```sh
pnpm --filter @laraloop/core dev
pnpm --filter @laraloop/core dev:types
pnpm --filter @laraloop/playground dev
php apps/playground/artisan serve --host=127.0.0.1 --port=8000
```

Core watch preserves declarations; the type watcher updates them separately. The host consumes
`dist`, with no alias to core sources. Core rebuilds reach the browser through Vite, and may cause
a full page reload rather than preserving form drafts. Stop each process with Ctrl-C.
Before a compiled-assets check, stop Vite and verify `apps/playground/public/hot` is absent.

## Tests and quality

```sh
composer --working-dir=packages/laraloop test
composer --working-dir=apps/playground test
pnpm test:ts
pnpm quality:check
pnpm build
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
[developer report](../../specs/001-foundation/review.md) for evidence and environment limits.

## Table query scenario

Posts now exposes native PowerSearch with text search, Status (single/multiple), Featured and
Published on filters. Title and Published on headers sort in SQL; Title ascending is the default.
Type text and confirm its suggestion to search. Type a field label and select it to open its editor.
Single Select and operators without values confirm immediately; multiple choices, date ranges and
the segmented extension use native Apply. Cancel leaves the list unchanged. Use the token to edit
or remove a condition. Date tokens intentionally display the native “date range” summary.

Try pagination, reload and browser Back/Forward after changing criteria. Invalid direct URLs show
errors under PowerSearch without running the list query. For example, `?filters=%7B` offers
**Reset criteria**. Extended posts uses a local segmented Status filter alongside the existing
TextArea field extension. The segmented choice is sent only on Apply; removing its token clears it.

The manual database is preserved: its current contents determine available results. Do not reseed
it for this feature. Browser tests select `TableQuerySeeder` through the fixture's `seeder` option;
Foundation tests retain their default scenario. The protected `foundation:database --reset`
command accepts only `--seeder=FoundationSeeder` or `--seeder=TableQuerySeeder` and still refuses
any database other than the designated browser SQLite. The scenario has 27 editor-owned posts,
including duplicate titles, independent status/boolean combinations and fixed dates around
20–22 October 2026, plus a matching record belonging to another user.

Final qualification includes formatting and a quality gate **after** building:

```sh
composer --working-dir=packages/laraloop test
composer --working-dir=apps/playground test
pnpm test:ts
pnpm format
pnpm build
pnpm quality:check
pnpm test:browser
pnpm test:consumer
```

The browser suite includes both Foundation and Table query. Its mobile evidence is saved to
ignored `storage/app/table-query-mobile.png`. The consumer check also compiles a typed custom
filter registration from the packed public exports. See the
[Table query developer report](../../specs/002-table-query/review.md) for executed checks and limits.
