# Development

[Playground map](../README.md) · [Isolated tests](testing.md)

## Requirements and installation

The development checkout pins PHP 8.5 and Node 24.22.3. Use Composer 2 and pnpm 12.15.0.
The Playground supports PHP 8.3+ with SQLite/PDO and intl. The Composer locks target
PHP 8.3.33. Run `composer check-platform-reqs` to verify the running PHP.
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

| Email                      | Scenario                                                |
| -------------------------- | ------------------------------------------------------- |
| `editor@example.test`      | 30 owned posts (new seed); list, create, view and edit. |
| `reader@example.test`      | One owned post; view only.                              |
| `blocked@example.test`     | Panel access denied.                                    |
| `no-resource@example.test` | Resource access denied.                                 |
| `empty@example.test`       | Empty list and permission to create.                    |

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

## Temi del Panel

Il core prepara le skin native prima di build/typecheck/watch. Il Playground compila poi
`resources/js/themes/ocean/oceanTheme.ts` con `pnpm --filter @laraloop/playground build:themes`:
l'input estende l'export pubblico Petrol; l'entry importa solo `app-ocean.js` e `.css` generati.
Non modificare gli intermedi ignorati e non usare alias ai sorgenti core.

Dopo una modifica ai token, con i watcher attivi eseguire nell'ordine:

```sh
pnpm --filter @laraloop/core build:themes
pnpm --filter @laraloop/playground build:themes
```

Il watcher core rileva il JS/CSS ricompilato; il watcher host consuma `dist` e l'output custom.
La build iniziale rimane `pnpm build`; la sola `dev:types` non sostituisce la prima build JS.
Vedere i [percorsi dei temi](panels.md#temi-del-panel) e la [qualifica 055](../../../specs/055-panel-themes/review.md).
