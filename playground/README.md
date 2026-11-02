# Laraloop Playground

A real Laravel host for Laraloop, with SQLite posts, session authentication and policies.
Use synthetic local data only. All commands below run from the monorepo root.

## Panel navigation demo

Use <http://127.0.0.1:8011/search-demo/dashboard> and sign in as
`editor@example.test` / `password` at `/search-demo/login` when prompted. The existing
`GlobalSearchSeeder` prepares this demo and the second Panel; use the isolated database cycle
in [Global search demo](#global-search-demo), preserving the manual database and `.env`.

- **Content** groups Published posts and Comments; ordinary Posts remains in **Resources**.
- Internal pages keep Inertia and their active sidebar item. **Open host** loads `/host`
  as a complete document, with the default ExternalLink icon also when the sidebar is collapsed.
  It does not appear among command-palette Pages.
- Open the TopNav heading menu and choose **Dashboard Playground** to load
  <http://127.0.0.1:8011/dashboard-demo/dashboard>. Its menu returns to **Global search demo**.
- The first Panel shows the default LayoutPanelLeft icon; Dashboard Playground explicitly
  returns `null` and has no Panel icon. Its sidebar keeps the automatic Dashboard/Resources layout.
- Try different Light/Dark modes and sidebar width/collapse in each Panel, then switch back.
  The current menu destination has a check and does not navigate. On mobile, native Astryx
  presents the navigation in its Drawer, with the TopNav heading carried into its header.

Definitions are in [GlobalSearchPanel](app/Laraloop/GlobalSearchPanel.php) and
[DashboardPanel](app/Laraloop/DashboardPanel.php). No extra Panel, database schema or seeder is
needed. `pnpm test:browser panel-navigation.spec.ts global-search.spec.ts` covers the integrated
flows; all guard and configuration variants remain in PHP tests.

## Global search demo

Open <http://127.0.0.1:8011/search-demo/dashboard>; sign in at
<http://127.0.0.1:8011/search-demo/login> with `editor@example.test` / `password`.
The English Panel reuses the existing Post/Comment CRUD, Dashboard, Account and policies.
The `Posts` page is deliberately not opted into record search; `Published posts` and `Comments` are.

- Open Search or use Cmd/Ctrl+K: Pages appear without fetching records.
- Search `search`: at most five Post and three Comment candidates appear, in native groups.
- Choose `Search post 01`: this accessible draft is absent from the published Index but opens in Detail.
- Search `needle`: only the Comment slug matches; its long title and description remain visible,
  and selection opens `/search-demo/comments/needle-slug-only`.
- Try Light/Dark, compact view, Escape and page navigation. Search does not change the underlying
  Table criteria or discard a Form merely by opening and closing.

`GlobalSearchSeeder` uses the existing `foundation:database --reset --seeder=GlobalSearchSeeder`
command and **only** the explicit `tests/browser/environment.mjs` environment, after matching CLI
`foundation:database` and HTTP `/_browser/environment` against the designated browser SQLite file
with uncached configuration. Never run that reset against `.env` or the manual DB. The 030 demo
worker, if active on that file, must be identified and stopped before fixture resets and restored
afterward; see [queued actions demo](#queued-actions-demo). The search itself needs no worker.
For tests, run `pnpm test:browser global-search.spec.ts` with port 8011 free; the runner owns its
server. Reusing an already authorized isolated preview can use a temporary Playwright configuration
with `reuseExistingServer: true`, retaining the fixture's CLI/HTTP checks.

## Requirements and installation

PHP 8.3 with SQLite/PDO and intl, Composer 2, Node 24.22.1 and pnpm 12.15.0 are required.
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

## Panel authentication demo

The package login examples are `/auth/login` (English) and `/auth-it/login` (Italian), with
`/auth/posts` and `/auth-it/posts` as their explicit homes. They share the existing `web`
guard and Laravel password broker, reuse PostResource with its owner query, and retain
`/admin` and `/localization` on the host login. The shell's Sign out / Esci button submits
an ordinary POST; the host login also displays the standard recovery `status` flash.
See the [package authentication guide](../../packages/laraloop/README.md#panel-authentication).

For qualification, use the isolated environment from `tests/browser/environment.mjs`, whose
mailer is `array`: no external mail is sent. With ports checked and after the CLI/HTTP isolation
checks below, `foundation:database --reset --seeder=AuthenticationSeeder` prepares the shared
Foundation data plus one hashed reset token for `editor@example.test`. This seeder refuses to
run outside the verified browser database. Do not use it on the manual database.

Start the isolated server from the repository root with `node tests/browser/server.mjs`.
The login URLs then use `http://127.0.0.1:8011`. The fixture reset URL is
`/auth-it/reset-password/authentication-demo-token?email=editor%40example.test` (also available
under `/auth`). It is subject to the broker's normal expiry and single use; a real link request
for that account can replace it. It exists only for UI exploration. Tests with Notification fake
qualify real broker issuance and links; the browser fixture does not demonstrate email delivery.

The ordinary seeded password is `password`. Recovery/reset does not automatically sign in.
After editing credentials or consuming the token in the isolated demo, prepare the fixture again
only when the database is not being used for a review. The live review state is recorded in the
spec report; process restart alone must not reset it. No new migration or manual seeding is
needed for the authentication feature. The app User now uses Laravel Notifiable, and the Italian
validation catalog includes the fixed authentication forms' rules.

## Account Settings demo

Two Panels reuse the host login and the existing PostResource:

- `/account-demo/account`: default Profile and Password, no language preference.
- `/account-custom/account`: profile with Company, local profile Tabs and horizontal labels,
  plus EN/IT Language. Its Post list confirms the shared shell and effective language.

See [AccountPanel](app/Laraloop/AccountPanel.php),
[CustomAccountPanel](app/Laraloop/CustomAccountPanel.php) and
[AppAccount](app/Laraloop/Accounts/AppAccount.php). The additional migration adds nullable
`company` and `locale` to the host users table; it does not belong to the PHP package.
Do not migrate an existing manual database without authorization.

`AccountSettingsSeeder` composes the common users/posts and sets the editor's company to
`Example Studio`, leaving locale null. Prepare it only in the verified disposable browser
SQLite using `foundation:database --reset --seeder=AccountSettingsSeeder`, after the same CLI/HTTP
checks in [isolated qualification](#isolated-qualification). Preserve an in-use preview until its
reuse is agreed. This reset replaces test data, including changes made during UI review.

The delivered preview is [Account Settings](http://127.0.0.1:8011/account-custom/account).
Sign in as `editor@example.test` / `password` (synthetic fixture credentials). Try the default
Panel too; a preference saved in Custom Account does not change the monolingual Panel.
Saving each form leaves the other forms' drafts untouched. Password changes affect subsequent
sign-ins in this shared fixture; restoring the seeder restores the fixture password.

Email verification is qualified in package tests with a compatible model and Notification fake;
Playground User is not made MustVerifyEmail just for this demo. Runtime details and review status
are in the [026 report](../../specs/026-account-settings/review.md).

## Primitive posts: multiline text and numbers

`PrimitivePostResource` extends PostResource and is registered in the English and Italian
Panels at `/admin/primitive-posts` and `/localization/primitive-posts`. It demonstrates
Textarea, integer Quantity, nullable Rating (0–5, step 0.5), NumberColumn/Entry, Edit in
Dialog/panel and the Set quantity Action. The [package API](../../packages/laraloop/README.md#multiline-text-and-numbers)
describes validation and numeric limits. Rating in Detail deliberately uses a custom
`value / 5` format; the Table uses the request locale.

The additive migration introduces nullable description, quantity and rating on posts.
FoundationSeeder enriches only the first three existing demo posts, preserving titles
and counts. Use the verified isolated browser environment for the delivered preview
on port 8011; do not run migrations or seed over an existing manual database to try it.
The first three posts demonstrate zero, null, quantities 2/10 and rating 1.3.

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
command accepts `--seeder=FoundationSeeder`, `--seeder=TableQuerySeeder` or
`--seeder=ResourceActionsSeeder`, `--seeder=ResponsiveShellSeeder` or `--seeder=DetailRelationsSeeder` and still refuses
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

The browser suite includes Foundation, Table query, Resource Actions and UI consolidation. Its mobile evidence is saved to
ignored `storage/app/table-query-mobile.png`. The consumer check also compiles a typed custom
filter registration from the packed public exports. See the
[Table query developer report](../../specs/002-table-query/review.md) for executed checks and limits.

## Resource Actions scenario

PostResource declares standalone/row/bulk commands in Table, record commands in Detail, and
Edit commands in Form. Each surface is explicit; the host PostActions factory shares only behavior:

- **Feature/Unfeature** toggles `is_featured` directly, independently of publication status.
  **Publish** opens the Date parameter Form; **Unpublish** uses confirmation only and clears
  the publication date. Both recheck the persisted state and their explicit policy ability.
  A featured draft is denied Publish with “Unfeature this post before publishing.”
- **New draft** is standalone. **Open host** performs a full document navigation.
- **Remove** on Detail is a custom destructive command with native confirmation and an Index redirect.
- **Create** is the Index primary. **Publish** is the explicit Detail/Edit primary, outside
  secondary overflow; its label and icon follow the persisted publication state. Comment/Note Detail
  use Edit as their primary. Secondary standalone commands use **Actions** in the header
  at every viewport. Bulk uses visible buttons on desktop and **Bulk actions** on mobile;
  row View/Edit use icons on desktop and all row commands use **More actions** on mobile.
- Select visible rows, move between pages or change sort/page size: choices stay local to the
  current search. Changing filters resets them. **Select all** selects every matching result
  across pages; unchecking adds exclusions. The X with **Clear selection** tooltip clears selection. Select all hides in global mode,
  while the summary shows **All selected · N excluded**.
  With page size 100, deselecting all rows closes bulk mode when the page contains all results.
- The bulk toolbar wraps when space is insufficient. Search and its toggle are hidden during selection and return to
  their prior open/closed state afterward. View settings are retained. There is no Show selected
  view or selection in Index URLs. Native history remounts clear local selection.
- **Publish all selected** blocks on any applicable denial; **Publish selected** skips
  policy-denied drafts and reports their count. Both ignore already published records.
  **Unpublish selected** is a separate bulk operation and processes only published records. Try a denial, then clear selection: the banner stays separate from
  both the bulk and ordinary toolbar. Keyboard navigation and Escape remain native.

Use existing data on port 8000. Never reseed the manual database to reproduce an action scenario.
The browser fixture selects `ResourceActionsSeeder` explicitly: 31 numbered owned posts, two
already published (02 and 29), two featured drafts denied publication (03 and 28), one owned
post outside the numbered search, and a foreign match.
Reset still requires the verified, designated browser database. The current preview and environment
are recorded in the [017 developer report](../../specs/017-dynamic-actions/review.md); temporary
exploration assets from earlier sessions are not assumed to remain available.

The Action journeys cover parameters/unsaved Edit state, standalone/destructive navigation,
bulk selection and denials, preparation cancellation/late response/session recovery, keyboard,
mobile overflow and flash history. A 200 HTML preparation response is rejected as a load failure.
The screenshot is saved to ignored `storage/app/resource-actions-mobile.png`.
The tarball consumer includes Action types and host icon overrides alongside Field/Filter smoke checks.
`dynamic-actions.spec.ts` adds record independence, stale Form-to-confirmation, nullable direct
preparation with cancellation, explicit bulk operations and Related boolean toggles. The narrow
transport fixture for direct nullable preparation still sends its one permitted POST to the real runner.

Comments also declare **Approve/Unapprove** in row, Detail and Edit groups through CommentActions.
Only `approved` changes; `can_read`, PrefixComment and the Related View-only override are preserved.
Use RelatedTablesSeeder in the verified isolated database for this scenario; no manual migration
or reseeding is required. In the demo, Foundation post 01 is a draft and Foundation post 02 is
published/featured. Related review A → Comments contains alternating approved states.

## UI consolidation scenario

The same compiled preview now uses a persistent, collapsible Astryx shell. PostResource declares
`icon(): ?string` as `app:posts`, registered with Lucide Newspaper in the host theme.
Use existing manual data on port 8000; these presentation checks need no reseeding:

1. Collapse the sidebar, open a Detail, move to Edit and return to Index. The sidebar stays collapsed.
2. Scroll the list and try Back/Forward; navigation and the page heading remain in the shell.
3. Open **View options**. Hide Status, move Published on with the arrows, change density and enable
   either sticky edge. The last visible data column cannot be hidden. Checkbox and commands stay fixed
   in their technical positions and do not appear in Columns. Start pins the first visible data column
   and selection checkbox; End pins only the action column and is unavailable without row commands.
4. Search, sort and change page. View settings remain; switching Resource resets them. Selecting rows
   reveals the existing bulk toolbar; clearing selection restores View options.
5. At a narrow viewport, use native navigation and the View options bottom sheet. Start sticky is temporarily
   disabled; the compact actions column can remain sticky. End sticky is suspended while a panel is open. Returning to a wide viewport restores the chosen edges.

The UI journeys reuse ResourceActionsSeeder on the isolated browser database. A DTO-only response
fixture covers colliding column names and absent row commands without adding a test-only Resource,
migration or API. Server authorization and queries remain covered by the PHP and existing journeys.
The [004 developer report](../../specs/004-ui-consolidation/review.md) records actual qualification,
preview state and UI items awaiting Human review.

## Responsive shell scenario

The Index defaults to 25 rows. Use **Rows per page** in its footer to select 10/25/50/100;
changing size returns to the first page while preserving criteria and selection. On desktop the
header and footer stay visible; the table content scrolls independently on desktop and mobile. The size menu opens above the footer in both modes. Use Back/Forward after viewing a
record to check restoration in the corresponding region.

Resize the sidebar by dragging its separator or using arrow keys, collapse it, navigate and
reload. Width and collapse are native Astryx preferences per Panel. **Color mode** in TopNav
selects Light/Dark/System; System follows OS changes while the page is open. The choice is local
to the browser and Panel, with no account settings or host configuration changes.

`ResponsiveShellSeeder` composes the Action scenario and adds volume records for 121 owned rows,
with one foreign match retained. Only the verified browser SQLite is reset by fixtures. Existing
manual data is preserved; the seed counts above describe new isolated scenarios, not the current
manual preview.

The isolated `browser-testing` environment also registers `BrowserPanel` at `/_browser/panel/posts`,
reusing scoped Post resources and the same seeded users. It is absent from the manual preview.
The browser journey sends a real Inertia request to this Panel and checks the native 409/location
response followed by a document load; props are not replaced. Internal Resource visits keep the
document, and returning to each Panel restores its own preferences. PHP tests cover asset-version
changes and access controls. Invalid Index URLs and empty views have contextual recovery without
changing global selection; use a nonexistent search in the manual preview to inspect Clear filters.

The [007 report](../../specs/007-responsive-shell/review.md) records actual checks,
environment limits and the separate pending independent/UI reviews.

## Structured Forms and related records

Posts uses a flat Detail schema; Extended posts uses two responsive Section cards and the local
`app:post-status` Entry. The ordinary AdminPanel registers Related posts, Comments and Attachments;
BrowserPanel inherits the same registrations once. Related posts uses a long title as route key, Comments plus attachment metadata,
and an empty “Comments awaiting review” tab. The child registrations retain their own scopes
and policies. This example does not enable uploads or relationship editing.

Related posts has Content/Publication Form tabs, Section/Grid and native FormLayout. Content
uses the local ParagraphTitle renderer in a vertical FormLayout containing a horizontal-labels
group, with an explicit description and label tooltip. Publication uses responsive Grid for
Status/date (default end) and separate native Sections (default stretch). Featured has a native
description. The Publish Action also demonstrates nested parameter layouts. Save validates every participating field,
opens the first invalid tab and focuses its control. Tabs preserve unsaved values locally.
Posts/Extended retain their ordinary flat Forms. Related posts uses its title in URLs: changing
the title redirects to the new Edit URL.

### Temporary Form proof of concepts

The `FormExamples/` Resources extend the same PostResource and replace only Create/Edit Forms,
plus their navigation identities. They share its Post records, scope, policies, Table, Detail
and Actions. Saving through one example changes the same record in the other examples. They
are temporary UI review material, requested by Human, without dedicated Playwright journeys.
No schema changes, new attributes or seed data are required.

| Resource path under `/admin` | Create                                                | Edit                                               |
| ---------------------------- | ----------------------------------------------------- | -------------------------------------------------- |
| `posts`                      | Flat native FormLayout                                | Flat native FormLayout                             |
| `form-sections`              | Native Sections, with/without description             | Same Sections                                      |
| `form-vertical`              | Explicit vertical FormLayout                          | Same layout                                        |
| `form-horizontal`            | One horizontal row                                    | Same layout, native no-wrap limit                  |
| `form-horizontal-labels`     | Native lateral labels                                 | Same layout                                        |
| `form-nested`                | Vertical group with an inner horizontal row           | Same nesting in a titled Section                   |
| `form-grid`                  | Responsive field Grid with `repeat: fit`, default end | Explicit Card around a Section Grid, maxWidth 1120 |
| `form-mixed`                 | Unbounded fields, mixed Grid, Section and FormLayout  | Shared Title and root Tabs with Grid content       |

Open a path with `/create`, or use Edit on any existing Post from its Index. The explicit
horizontal example intentionally demonstrates native non-wrapping behavior. The Checkbox
retains its own label arrangement; it does not have a label tooltip.

### Additive manual preparation

Before touching an existing manual database, inspect the command and target:

```sh
php apps/playground/artisan foundation:database
php apps/playground/artisan migrate:status
```

Require `local`, `sqlite`, the intended manual file and `configCached: false`. Back up that
verified SQLite database, check the existing users/posts tables and `editor@example.test`
account, and preserve `.env`. Only if the relational migration is missing, apply that file:

```sh
php apps/playground/artisan migrate --path=database/migrations/2026_10_27_000001_create_detail_relations_tables.php
php apps/playground/artisan db:seed --class=RelationExamplesSeeder
```

When the migration is already applied, run only the seeder. RelationExamplesSeeder requires the
existing editor and adds missing demo records in a transaction: two posts, 31 approved comments,
one other-parent comment, two attachment metadata rows, and one out-of-scope comment if the
reader account exists. Existing records are retained, including manually edited values; no
users are created. Comment slugs identify the demo parents even after a title change; attachment
identity is parent plus name. It never calls FoundationSeeder or resets tables. Do not use
`migrate:fresh`, `--reset` or FoundationSeeder against the manual database.

Open [Related posts](http://127.0.0.1:8000/admin/related-posts) and
[Comments](http://127.0.0.1:8000/admin/comments) as the existing editor. Open the post starting
“Detail example” for related Comments and attachment metadata, or Create/Edit for the structured
Form. The Comments index shows the moderation registration's unapproved records; the parent
relation shows approved comments according to its own local query. No relation editing or upload
is introduced.

### Isolated qualification

Build from the root with `pnpm build`, then start the isolated
server in a separate terminal (port 8011 must be free):

```sh
node tests/browser/server.mjs
```

Prepare its fixture from the root only after comparing CLI/HTTP targets. This command verifies
the actual environment, SQLite realpath and absence of cached configuration before using the
guarded Artisan reset; it affects only the disposable browser fixture:

```sh
node --input-type=module <<'JS'
import { execFileSync } from 'node:child_process';
import { realpathSync } from 'node:fs';
import { app, database, environment, baseURL } from './tests/browser/environment.mjs';
const artisan = (args) => JSON.parse(execFileSync('php', ['artisan', ...args], {
  cwd: app, env: environment, encoding: 'utf8',
}));
const cli = artisan(['foundation:database']);
const response = await fetch(baseURL + '/_browser/environment');
if (!response.ok) throw new Error('HTTP target unavailable');
const http = await response.json();
for (const state of [cli, http]) {
  if (state.environment !== 'browser-testing' || state.connection !== 'sqlite' ||
      state.configCached || realpathSync(state.database) !== realpathSync(database)) {
    throw new Error('Unsafe database target');
  }
}
console.log({ cli, http });
console.log(artisan(['foundation:database', '--reset', '--seeder=DetailRelationsSeeder']));
JS
```

Open `http://127.0.0.1:8011/login`, sign in as `editor@example.test` / `password`, then visit
`http://127.0.0.1:8011/_browser/panel/related-posts`. Open the record starting “Detail example”.
Comments has 31 rows, a default size of 10 and sortable columns; Comment 02 has no View link.
The excluded child-scope and other-parent records never appear in its Comments list. Use the
metadata and empty tabs, browser history, a direct `?sort=unknown` URL and Reset criteria.
Feature on a relation returns to the parent Detail. Light/Dark and a 390px viewport exercise
long headers and tab overflow. The reader account can inspect its own parent but cannot access
Comments, whose `viewAny` requires the editor capability.

The relational migration is a host example, not a core migration. Other hosts must define their own
models, HasMany methods, registered Resources and policies. Stop only the isolated server you
started before running Playwright; the suite refuses server reuse and resets the same fixture.
Evidence and current review status are in the [009 report](../../specs/009-detail-relations/review.md).

The Form journeys cover Create/Edit with title route keys, false/null, local tab state,
server errors and focus, keyboard activation, and native layout at desktop/mobile sizes in
Light/Dark. A DTO fixture removes the host status default to exercise errors in two tabs;
Laravel validation and saving remain real. Layout-only DTO variants qualify native horizontal
and horizontal-labels using the same Field renderers. The ordinary demo uses responsive Grid
because horizontal intentionally does not wrap. The Action suite exercises the shared schema
composer in parameter dialogs. See the [010 report](../../specs/010-form-layouts/review.md) for
executed checks, manual additions and independent/UI review status.

## Comment → Post selector

Comments now has Create/Edit page actions and a structured form with Content and Post tabs.
The Post Typeahead searches published posts within the current user's registered Post scope,
showing the title and publication status. CommentResource assigns the authenticated owner in Create through `beforeSave()` and preserves it
in Edit. Its `afterSave()` logs only the Comment ID and operation. The model generates a UUID slug
on creation; those attributes and moderation flags are not editable form inputs.

Open `/admin/comments/create`, enter a comment, select a published post and save. Edit shows
the persisted selection even if it is now a draft; such a draft cannot be newly selected.
The source Comment keeps its own slug when its Post changes. No manual migration or seeder
is needed for this feature: existing manual records are preserved.

The isolated `BelongsToSeeder` composes the existing relation scenario, including more than ten
published candidates and `/admin/comments/belongs-to-draft/edit` linked to Foundation post 01.
Search for Foundation post 30 to find a candidate beyond the initial ten. Empty the Post or
Comment and submit to inspect Laravel errors, tab revelation, focus and retained selection.
This seeder refuses non-browser database targets. Use the verified fixture workflow above;
never seed/reset the manual database for these checks. A running isolated preview must be
coordinated before test fixture resets. The three BelongsTo journeys reuse ResourceFormPage.

See the [011 delivery report](../../specs/011-belongs-to/review.md) for executed checks, preview
addresses and independent/UI review status.

## HasMany CRUD

Related posts → Comments inherits Create/View/Edit from CommentResource. Create is in the tab
toolbar; the parent header uses its own Post Detail (Edit and primary Publish). Comments awaiting
review overrides Table groups with View only, without removing Edit from the child Detail or View
from the child Edit Form. The Comment form keeps its Content/Post tabs: in the contextual flow,
Post is selected and disabled. Save and cancel return to the relation with its defaults; list
criteria are not carried into CRUD URLs. View/Edit use the Comment slug under the parent's route.

`PostPolicy::addComment()` demonstrates an application rule: featured posts reject a new Comment
with the public message “Comments are closed for featured posts.” This applies to both related
Create and a new association selected in the ordinary Comment form. Changing an existing Comment
without changing its Post remains allowed. The Typeahead still lists candidates independently
of this addition decision.

For isolated review, use `HasManyActionsSeeder` through the verified Artisan workflow above,
replacing `--seeder=DetailRelationsSeeder`. It composes BelongsToSeeder, makes the long-title
Related post published/unfeatured and adds “Comments closed example”. BelongsToSeeder uses
unfeatured posts so its selector journeys remain independent of the demonstration denial.
Neither seeder may target the manual database. No new migration is required.

On port 8011, sign in as `editor@example.test` / `password`, open `/admin/related-posts`, then the
“Detail example…” record and Comments. Change sort/page size, open Create, leave Comment empty
to inspect validation, then fill and save. The new Comment is unapproved by the host default:
find it in Comments awaiting review, not in the approved list. View/Edit Comment 06 in Comments
to try refresh, return and Save. In `/admin/comments/create`, select “Comments closed example”
to inspect the addition denial and retained form values.

Three HasMany journeys reuse the existing fixture and page objects; authorization and native
Eloquent configuration are covered in PHP. See the [012 report](../../specs/012-hasmany-actions/review.md)
for executed checks, preserved environments, preview and pending independent/Human UI reviews.

## Record deletion scenario

`NoteResource` is registered in the ordinary AdminPanel at `/admin/notes`. It demonstrates
Delete, Restore and ForceDelete on rows, Detail and the bulk toolbar; Delete is also available
on Edit. TrashedFilter offers Active, Deleted and All through native PowerSearch. Notes use
Laravel SoftDeletes and ordinary ownership policies. Post and Comment keep their existing deletion behavior.

Use `RecordDeletionSeeder` only through the verified browser fixture workflow above. It creates
32 owned notes (16 active, 16 trashed), plus two foreign-owner notes, alongside Foundation users.
The delivered isolated preview is [Notes on port 8011](http://127.0.0.1:8011/admin/notes), using
`editor@example.test` / `password`. The synthetic reader can view its own notes but cannot modify them.

Try cancelling and confirming a row Delete, filtering Deleted with search, opening Detail and
restoring the note. ForceDelete has an explicit irreversible confirmation. With All and page
size 10, Select all plus an exclusion demonstrates execution across pages; a Restore on only
active rows shows the existing no-records feedback. The browser regression file is
`tests/browser/record-deletion.spec.ts`.

The manual database is **not migrated or seeded** by this delivery. Its existing pages remain
available, but Notes requires the additive `2026_10_27_000002_create_notes_table.php` migration
before use there. Applying pending migrations to a preserved manual database requires a separate
authorized step after inspecting the actual target and pending migrations. Do not run the browser
seeder or `migrate:fresh` on the manual database. No SQL table checks hide the Resource at boot.

Qualification, tool limitations and pending independent/Human reviews are recorded in the
[013 report](../../specs/013-record-deletion/review.md).

## Related Tables scenario

`RelatedTablesPostResource` is available in the ordinary AdminPanel at `/admin/related-table-posts`.
It retains the existing Post CRUD/Form and adds Comments, Awaiting review and Notes tabs. Comments
inherits search, Approved filter, Create/View/Edit, a **Prefix comments** bulk Form and Delete.
Awaiting review removes search/filters and replaces the Table groups with View only. The child
Detail/Edit retain their own actions. CommentResource declares **Prefix comment** in row,
Detail and Edit groups through the small host `PrefixComment` factory; the View-only override
removes it only from that Table. Notes reuses the
three deletion presets and TrashedFilter. Other Related posts examples retain their tab definitions.

Use `RelatedTablesSeeder` through the verified isolated Artisan workflow above. The fixture adds
**Related review A**, **Related review B** and **Related empty**. Each populated parent has 32 owned
comments and 32 notes (half trashed), plus foreign-owner records to check scope boundaries. Existing
unparented notes remain valid. The nullable `notes.post_id` migration runs only in the isolated
qualification database; this delivery does not migrate or seed the manual database.

Review [Related review A → Comments](http://127.0.0.1:8011/admin/related-table-posts/Related%20review%20A/comments)
with `editor@example.test` / `password`. Try search + Approved, View options, sorting and pagination;
select rows, then Select all and exclude one before Prefix comments. The return keeps list criteria.
Try **Prefix comment** from a row (More actions), child Detail and Edit. Submit an empty Prefix
to check validation, then a value to execute it. In Edit, change Comment without saving: the
command prefixes the persisted body and preserves the unsaved input. View shows the saved result.
In Notes, try row Delete with Cancel/Confirm, Deleted → View → Restore, and Delete from Edit.
Record-page removals return to the canonical Notes tab; a row Restore in Deleted keeps list
criteria and removes the restored row from the result. Delete permanently requires its explicit
confirmation. Bulk Restore/Delete/Delete permanently remain available. In Related
empty, Create stays available and Save returns to the canonical Comments tab. Bulk queries never
inherit the child Index-only query, and cannot reach another parent.

Parent tabs, Related header and pagination remain visible while the table body scrolls on
both desktop and mobile. The 021 layout uses fill height within AppShell. Current qualification
and review status are in the [021 report](../../specs/021-resource-ui-integration/review.md).
UI Human approval remains separate.

## Resource Forms in Dialog

The dedicated **Dialog posts** (`/admin/form-dialog-posts`) and **Dialog comments**
(`/admin/form-dialog-comments`) Resources demonstrate the Table opt-in without changing the
ordinary Posts/Comments page flows. They reuse those models and Form definitions; Dialog posts
adds Content/Publication tabs and a longer publication layout for scroll checks. Its Edit action
also appears inline on desktop. Dialog comments exercises the native Post Typeahead.
These examples configure [record titles](../../packages/laraloop/README.md#record-titles)
from Post title and Comment body, including Related Edit. Panel posts uses the same title
attribute. The Form header shows Create/Edit with a loaded subtitle on Edit; compact touch
uses a tall BottomSheet while mouse uses Dialog. Resize preserves the open Form draft.

For an isolated demo use the existing `RelatedTablesSeeder` through the verified browser fixture,
never the manual database. The 019 delivery leaves this scenario at
[preview 8011](http://127.0.0.1:8011/admin/form-dialog-posts); sign in with
`editor@example.test` / `password`. To restart the isolated server without resetting data:

```sh
node tests/browser/server.mjs
```

Create a Post, reopen Edit, change tabs and cancel. On **Dialog comments**, submit a body without
a Post to reveal the invalid Post tab, then search for **Related review A** in the Typeahead and
save. On **Dialog posts**, open **Related review A → Comments**: Create/Edit use the same dialog,
with the parent fixed and the current tab/query preserved. The ordinary `/admin/posts/create`
and direct Edit URLs still render full pages with their configured header actions.

`resource-form-dialogs.spec.ts` reuses the Laravel scenario and adds a small ResourceFormDialog
Page Object. It covers CRUD/feedback, tab validation, Typeahead, Related selection/context,
late preparation, blocked duplicate writes, public failures and native mobile scroll.
Coordinate reuse of an active 8011 demo before running fixture resets.

## Resource Details in Dialog

**Detail dialog posts** (`/admin/detail-dialog-posts`) extends the Related table example.
View opens the existing Detail with Section/Grid and the local `app:post-status` Entry.
Comments and Notes opt in on their local Related tables; the ordinary Resource registrations
and the Form Dialog examples keep their existing behavior.

Use the same isolated `RelatedTablesSeeder` scenario and demo credentials above. Open
**Related review A → View → Open full page → Comments**, then View a Comment. In **Notes**,
filter **Deletion status → Deleted** and View a trashed Note. Close retains the current list;
Open full page shows its ordinary commands and the contextual return link. No reset of the
manual database is required. The 020 demo is available at
[preview 8011](http://127.0.0.1:8011/admin/detail-dialog-posts).

`resource-detail-dialogs.spec.ts` reuses the Laravel fixture and ResourceDetailDialog Page
Object to check reads, list state, Related routes, cancellation, public errors and mobile scroll.
See the [020 report](../../specs/020-resource-detail-dialogs/review.md) for qualification and limits;
independent review and Human UI approval remain separate.

## Resource UI integration (021)

Core, Neutral and the Astryx build CLI are pinned to **0.7.5 stable**. No lab package or
prototype source alias is used. The prototype is a visual reference, not the CRUD implementation.

**Panel posts** at `/admin/panel-posts` reuses Post, its existing Form/policies, and the
`RelatedTablesSeeder` scenario. Create/Edit use the side panel, View opens the read-only panel,
and the row activates View. Open full page keeps ordinary details and Comments navigation;
Comments demonstrates panel Create/Edit with its fixed parent. Existing Posts and Dialog
examples retain page and Dialog presentations. Reset only through the verified browser fixture
workflow above; the manual database is not a test target.

Native Section/Card mapping has no implicit Cards. `form-grid` demonstrates an explicit Card
and 1120px Form limit; `form-mixed/create` demonstrates `maxWidth(null)`. Other Forms default to
720px. Main tabs belong to the header, and one HTML form owns submission from the footer.
Details remain unrestricted in width. FormLayout directions keep native Astryx behavior.

Posts exposes quick Status and Featured; Panel posts uses the existing multi-value Status
operators. Notes exposes Deletion status, and Comments exposes Approved. Advanced search and
quick controls share URL criteria; changing mode or selecting records does not create another
filter state. View options remains the existing implementation.

`resource-ui-integration.spec.ts` covers row/keyboard activation, resize, dirty close/replacement,
viewport continuity, delayed/denied reads, validation/processing/success, Related parent binding,
and quick/advanced filter equivalence. Existing Form and Dialog journeys cover the shared
renderers. Actual qualification and environment limits are recorded in the
[021 delivery report](../../specs/021-resource-ui-integration/review.md).

### Action placement and compiled core styles

`panel-posts` reuses the ordinary New draft command as a secondary inline desktop Action
(menu on mobile). Its View preset is named `inspect` to demonstrate capability-based defaults;
Edit explicitly uses the desktop menu and an inline mobile button. Feature selected overrides
bulk placement to menu/inline. The related Comments keep ordinary View/Edit without icons:
their labels must remain visible on desktop. Other examples retain the standard defaults.

Use ordinary Posts with its sidebar open at 800/900px and select a row to check native bulk
wrapping. At 390px the default bulk menu remains adaptive. Header/row configurations with many
inline Actions have an accepted space limit; choose menu placement rather than relying on
measurement or automatic regrouping. `iconButton()` controls inline appearance, not placement.

The core's own StyleX declarations are compiled by its build/watch. Playground imports the
prepared `@laraloop/core/style.css` and does not compile core/Astryx/Neutral sources. Active
quick filters keep their input border and use token background/weight; sticky cells use the
page surface in Light/Dark. `pnpm test:consumer` verifies the same styles in an isolated host.

## Localization scenario

`/localization/posts` uses Italian; `/admin/posts` remains English. Both Panels reuse the
existing records, policies and Resource implementations. The Italian Panel also exposes
Extended posts, Related tables, Notes, Comments, attachments and the Dialog/panel examples.
See the [package localization guide](../../packages/laraloop/README.md#localization).

The host keeps application labels in `lang/{en,it}/demo.php` and the exercised Italian
validation rules in `lang/it/validation.php`. Login and a complete Laravel validation catalog
are intentionally outside this example. Sparse `lang/vendor/laraloop/it` overrides change
Save to “Salva modifiche”, a public denial and native pagination's next-page label.
`config/laraloop.php` registers `editor`; the existing ParagraphTitle renderer shows a local
ICU word count. Its accessible “Word count” label is deliberately English-only to demonstrate
per-key extension fallback, while the visible count is Italian.

Use the isolated browser scenario `RelatedTablesSeeder` for the full demo. The regular
Playwright fixture verifies CLI/HTTP database identity before reset; never reset the manual
database for this scenario. Account `editor@example.test` / `password` is supplied by the
existing isolated seeder. Tests: `pnpm test:browser -- core-localization.spec.ts`.

## Dashboard demo

The isolated Dashboard demo exposes:

- English: `http://127.0.0.1:8011/dashboard-demo/dashboard`
- Italian: `http://127.0.0.1:8011/dashboard-it/dashboard`

Sign in with the synthetic Foundation editor `editor@example.test` / `password`. Each Panel
has its own login route; an existing host session also works. The sidebar links Dashboard
and Posts, and Account is in the TopNav. DashboardPanel explicitly selects Dashboard as home.

DashboardWidgetsSeeder reuses Foundation users/posts and assigns relative dates, quantities
and ratings. Editor counts are 10/18/24 for 14/30/90 days, with quantity sums 20/44/68; another
user's post stays excluded. Examples cover all Counter appearances, a reusable class with
independent periods, a custom CounterResult, missing ratings, Goal over 100% and the local
PublishingSummary Widget. These values remain reproducible when the fixture is regenerated.

The English Panel also demonstrates the 028 catalog: matching status bar/donut Partitions,
Daily posts with current/previous dates, Daily ratings with null gaps, Quantity by status bars,
and Top posts with a local Badge Column. At 30 days, the Partitions show 9 Draft and 9 Published
(50% each); Top posts lists posts 11–15 at quantity 3, ordered by ID for ties. Its 90-day period
shows posts 19–23 at quantity 4. Choosing 1 day on Top posts or the status/rating examples shows
the empty state; the Table link remains available. Each period is independent. The Italian
Panel retains the 027 examples. No additional seeder or migration changes these fixture totals.

The browser fixture verifies CLI/HTTP environment, real SQLite path and uncached config before
`foundation:database --reset --seeder=DashboardWidgetsSeeder`. It uses only
`storage/framework/testing/browser.sqlite` with `tests/browser/environment.mjs`; never run the
reset against the manual database or change `.env` to make the demo work. The dedicated server
is `node tests/browser/server.mjs` from the repository root, when port 8011 is free. Reuse an
already running demo. The final spec report records qualification and the delivered preview.

## Database notifications demo

The isolated browser preview at `http://127.0.0.1:8011/notifications-demo/login`
uses `NotificationsPanel`, reusing the existing Dashboard, Posts Resource and Account.
Sign in with `editor@example.test` / `password`; the home is
`/notifications-demo/dashboard`. `reader@example.test` / `password` has its own notification.

`DatabaseNotificationsSeeder` composes the Dashboard scenario and adds 30 editor
notifications (23 initially unread): a native `PostPublished` Laravel notification,
ordinary builder deliveries, all tones, long plain text, a local post link and an external
link. A second recipient and an unrelated host payload demonstrate the query boundary.
The dedicated standard migration creates the native Laravel notifications table.

Use the explicit environment from `tests/browser/environment.mjs`. With the isolated
`browser-testing` SQLite connection verified by `foundation:database` and
`/_browser/environment`, reset using Artisan
`foundation:database --reset --seeder=DatabaseNotificationsSeeder`. The command's whitelist
and isolation checks reject manual or foreign databases. The browser suite uses the same
verified fixture; no seeder is run against the manual database.

Start the compiled preview with `node tests/browser/server.mjs` when it is not already
running, after `pnpm build`. It serves port 8011; do not replace another process just
because that port is occupied. The demo does not require changes to `.env`.

For manual review: open the Bell; load the second portion; switch All/Unread; use a row
menu to mark/read/dismiss; mark all read; follow the published-post notification. Check the
Drawer at desktop/mobile widths and in Light/Dark. A draft in `/notifications-demo/posts/create`
stays intact while notifications load. The theme and Account/logout controls are icon-only;
the Account menu still uses the shared Account page and ordinary POST logout.

## Queued Actions demo

Use `http://127.0.0.1:8011/operations-demo/posts` (or `/operations-demo/login`) and
`editor@example.test` / `password`. This single English Panel reuses Post CRUD and adds
record **Recalculate word count**, bulk **Recalculate selected**, and synchronous
**Recalculate now**. `word_count` is a separate nullable attribute derived idempotently
from `description`. The isolated fixture descriptions contain six words. **Test queued
failure** exists only in `browser-testing` and intentionally produces a generic failed result.

`OperationsSeeder` composes the Foundation users/posts. With CLI/HTTP identity verified
using `foundation:database` and `/_browser/environment`, the authorized isolated reset is
`foundation:database --reset --seeder=OperationsSeeder`. Use the explicit environment from
`tests/browser/environment.mjs`, never the implicit manual `.env` configuration. Stop your
own demo worker before fixture resets; preserve every unrelated process/database.

The demo Actions explicitly select `database` and queue `laraloop-operations-demo`, leaving
the default `sync` of other tests unchanged. Run the native worker with that same isolated
environment. From the repository root, this foreground command verifies both CLI and HTTP
before starting the worker; Ctrl-C stops it:

```sh
node --input-type=module <<'JS'
import { execFileSync, spawn } from 'node:child_process';
import { realpathSync } from 'node:fs';
import { app, database, environment, baseURL } from './tests/browser/environment.mjs';
const cli = JSON.parse(execFileSync('php', ['artisan', 'foundation:database'], {
  cwd: app, env: environment, encoding: 'utf8',
}));
const response = await fetch(baseURL + '/_browser/environment');
if (!response.ok) throw new Error('Preview environment unavailable');
const http = await response.json();
for (const state of [cli, http]) {
  if (state.environment !== 'browser-testing' || state.connection !== 'sqlite' ||
      state.configCached || realpathSync(state.database) !== realpathSync(database)) {
    throw new Error('Refusing to start a worker on a different database');
  }
}
const worker = spawn('php', ['artisan', 'queue:work', 'database',
  '--queue=laraloop-operations-demo', '--tries=1', '--timeout=60'], {
  cwd: app, env: environment, stdio: 'inherit',
});
for (const signal of ['SIGINT', 'SIGTERM']) process.on(signal, () => worker.kill(signal));
worker.on('exit', code => process.exit(code ?? 0));
JS
```

For tests, `consumeOperations()` uses a bounded `--stop-when-empty` worker and waits for
exit before the next reset. To review queued behavior, stop the dedicated worker, invoke a
record command and confirm that the value stays unchanged; then start the worker, reload
the Table, open the Bell and follow the result. Try global selection with one exclusion,
Back/Close, and the controlled failure. An unsaved Create Form remains intact behind the
Drawer. The spec report records the currently running worker PID/log and exact checks.
