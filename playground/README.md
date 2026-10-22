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
