# Panel map

[Development](development.md) · [Resource examples](resources.md) · [Tests and reset safety](testing.md)

All paths below use the current host (isolated review: `http://127.0.0.1:8011`).
Sign in at `/login` as `editor@example.test` / `password`. The eight demo Panels are
registered in every environment and share a switcher in the TopNav. Each has an explicit
home; switching performs a document load. Admin groups cover Content, Relations, Form
layouts and Detail presentation. Query scopes, policies and per-Panel preferences remain
independent. No extra dataset or reset is needed when exploring another Panel.

Panel classes live in `app/Laraloop/Panels/Demo`; the single host list is
`App\Laraloop\PlaygroundPanels`, used by registration and switchers.

| Class               | Home                                     | What to explore with PlaygroundDemoSeeder                                                                                                                                                                                              |
| ------------------- | ---------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| AdminPanel          | `/admin/posts`                           | CRUD/extensions; Relations → Related table posts: the long-title Detail example has Comments and Notes; Related posts also exposes attachment metadata; Playground empty relations has none. Form and Detail groups reuse those posts. |
| DashboardPanel      | `/dashboard-demo/dashboard`              | Counter, Goal, Partition, Chart and TableWidget; periods and zero/null values. Intentionally no Panel icon.                                                                                                                            |
| GlobalSearchPanel   | `/search-demo/dashboard`                 | Content group, published Index versus all authorized search candidates; page-only Posts and Open host.                                                                                                                                 |
| NotificationsPanel  | `/notifications-demo/dashboard`          | Bell with six mixed read/unread messages linking to real owned Posts.                                                                                                                                                                  |
| OperationsPanel     | `/operations-demo/posts`                 | Recalculate word count with a real database worker; results appear in the Bell. No completed Operations are fabricated by the seeder.                                                                                                  |
| AuthenticationPanel | `/auth/posts` (`/auth/login` for guests) | Native login, logout and password recovery.                                                                                                                                                                                            |
| AccountPanel        | `/account-demo/account`                  | Base Profile/Password, intentionally no Language form.                                                                                                                                                                                 |
| CustomAccountPanel  | `/account-custom/account`                | Profile with Tabs, custom Work/company, Password, Language and local Appearance.                                                                                                                                                       |

## Multi-value review

Open `/admin/primitive-posts` in Admin → Content. `Playground post 01` has five Channels
(including code `"0"` / Other) and three Audiences. Channels use a 240px Column with at most
two visible badges; `+N` reveals the remainder. Audiences wrap without overflow and have a
180px minimum. Quantity and Rating demonstrate the native flexible width; Title uses a
180px minimum. View options still control local ordering, visibility and sticky edges.

Create/Edit exposes the native MultiSelector and CheckboxList, with application limits of
five Channels and three Audiences. Try exceeding the limits, correcting, saving and clearing.
View reads the same choices. The row menu also offers Edit in dialog/panel; clicking the row
opens the existing Edit panel. The existing Feature selected command enables selection checks.
The isolated demo includes the nullable JSON migration and array casts; the manual database
is deliberately not migrated by this delivery.

## Fixtures

Classes in `app/Laraloop/Panels/Fixtures` are registered only in the environments below.
Their switcher contains the currently registered fixtures plus Admin as a return destination,
not the demo list. They keep specific configuration differences instead of duplicating demos.

| Class                      | Environments             | Home / purpose                                                              |
| -------------------------- | ------------------------ | --------------------------------------------------------------------------- |
| LocalizationPanel          | testing, browser-testing | `/localization/posts`; Italian Resource/extension catalog.                  |
| ItalianAuthenticationPanel | testing, browser-testing | `/auth-it/posts`, guest `/auth-it/login`; Italian authentication.           |
| ItalianDashboardPanel      | testing, browser-testing | `/dashboard-it/dashboard`; Italian and deliberately reduced Widget catalog. |
| BrowserPanel               | browser-testing          | `/_browser/panel/posts`; second Panel for isolation/preferences.            |

## Resource source map

Under `app/Laraloop/Resources`: `Posts`, `Relations`, `Notes`, `Operations`, `FormExamples`,
`DetailExamples`, `Search`. Existing Resource keys/slugs and the Comment `moderation`
registration are unchanged. Shared `Accounts`, `Actions`, `Widgets`, `Fields`, `Columns`,
`Entries` and `Filters` remain under `app/Laraloop`. Models and policies remain ordinary host
classes. Fixtures keep their dedicated scenario seeders; the walkthrough below also
explains individual capabilities and their focused datasets.

## Focused test scenarios

The demo Panels themselves are also exercised by Playwright. These focused fixtures keep
their original counts and failure cases; they are not additional Panels or the final review
state. Restore PlaygroundDemoSeeder after running them.

| Area                                  | Seeder                                      | Journey files under `tests/browser`                         |
| ------------------------------------- | ------------------------------------------- | ----------------------------------------------------------- |
| Integrated tour                       | PlaygroundDemoSeeder                        | playground-navigation.spec.ts                               |
| Navigation and search                 | GlobalSearchSeeder                          | panel-navigation.spec.ts, global-search.spec.ts             |
| Base Resource                         | FoundationSeeder                            | foundation.spec.ts                                          |
| Relations                             | RelatedTablesSeeder / DetailRelationsSeeder | related-tables.spec.ts, detail-relations.spec.ts            |
| Authentication and Italian fixture    | AuthenticationSeeder                        | panel-authentication.spec.ts                                |
| Both Account configurations           | AccountSettingsSeeder                       | account-settings.spec.ts                                    |
| Localization fixture                  | RelatedTablesSeeder                         | core-localization.spec.ts                                   |
| Dashboard and reduced Italian fixture | DashboardWidgetsSeeder                      | dashboard-widgets.spec.ts, dashboard-widget-catalog.spec.ts |
| Notifications                         | DatabaseNotificationsSeeder                 | database-notifications.spec.ts                              |
| Operations                            | OperationsSeeder                            | queued-actions.spec.ts                                      |
| BrowserPanel isolation fixture        | ResponsiveShellSeeder                       | responsive-shell.spec.ts                                    |

The detailed walkthroughs below refer explicitly to these focused seeders when showing exact
counts or names. They do not describe the currently installed integrated demo dataset.

## Panel navigation demo

Use <http://127.0.0.1:8011/search-demo/dashboard> and sign in as
`editor@example.test` / `password` at `/search-demo/login` when prompted. The focused
`GlobalSearchSeeder` prepares search-specific records; use the isolated database cycle
in [Global search demo](#global-search-demo), preserving the manual database and `.env`.

- **Content** groups Published posts and Comments; ordinary Posts remains in **Resources**.
- Internal pages keep Inertia and their active sidebar item. **Open host** loads `/host`
  as a complete document, with the default ExternalLink icon also when the sidebar is collapsed.
  It does not appear among command-palette Pages.
- Open the TopNav heading menu and choose **Dashboard Playground** to load
  <http://127.0.0.1:8011/dashboard-demo/dashboard>. Its menu includes all eight demo destinations, including **Global search demo** and Admin.
- The first Panel shows the default LayoutPanelLeft icon; Dashboard Playground explicitly
  returns `null` and has no Panel icon. Its sidebar keeps the automatic Dashboard/Resources layout.
- Try different Light/Dark modes and sidebar width/collapse in each Panel, then switch back.
  The current menu destination has a check and does not navigate. On mobile, native Astryx
  presents the navigation in its Drawer, with the TopNav heading carried into its header.

Definitions are in [GlobalSearchPanel](../app/Laraloop/Panels/Demo/GlobalSearchPanel.php) and
[DashboardPanel](../app/Laraloop/Panels/Demo/DashboardPanel.php). No extra Panel, database schema or seeder is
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

## Panel authentication demo

The package login examples are `/auth/login` (English) and `/auth-it/login` (Italian), with
`/auth/posts` and `/auth-it/posts` as their explicit homes. They share the existing `web`
guard and Laravel password broker, reuse PostResource with its owner query, and retain
`/admin` and `/localization` on the host login. The shell's Sign out / Esci button submits
an ordinary POST; the host login also displays the standard recovery `status` flash.
See the [package authentication guide](../../../packages/laraloop/docs/authentication.md#panel-authentication).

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
- `/account-custom/account`: redirects to Profile with Personal/Contact Tabs, horizontal labels
  and maxWidth(640). `/account-custom/account/work` is a separate custom Company form without
  an additional width limit. The collection also includes Password, EN/IT Language and Appearance.
  Open `/account-custom/account/appearance` to select Sage or Ocean. Save the theme and return
  to Profile with the browser Back button. The saved theme applies to both pages in this browser.

See [AccountPanel](../app/Laraloop/Panels/Demo/AccountPanel.php),
[CustomAccountPanel](../app/Laraloop/Panels/Demo/CustomAccountPanel.php) and
[AppAccount](../app/Laraloop/Accounts/AppAccount.php). The additional migration adds nullable
`company` and `locale` to the host users table; it does not belong to the PHP package.
Do not migrate an existing manual database without authorization.

`AccountSettingsSeeder` composes the common users/posts and sets the editor's company to
`Example Studio`, leaving locale null. Prepare it only in the verified disposable browser
SQLite using `foundation:database --reset --seeder=AccountSettingsSeeder`, after the same CLI/HTTP
checks in [isolated qualification](resources.md#isolated-qualification). Preserve an in-use preview until its
reuse is agreed. This reset replaces test data, including changes made during UI review.

The Account scenario is available at [Account Settings](http://127.0.0.1:8011/account-custom/account).
Sign in as `editor@example.test` / `password` (synthetic fixture credentials). Try the default
Panel too; a preference saved in Custom Account does not change the monolingual Panel.
Only the active Form is mounted. Navigating to another Form discards drafts and errors. Password changes affect subsequent
sign-ins in this shared fixture; restoring the seeder restores the fixture password.

Email verification is qualified in package tests with a compatible model and Notification fake;
Playground User is not made MustVerifyEmail just for this demo. Runtime details and review status
are in the [035 report](../../../specs/035-extensible-account/review.md).

## Localization scenario

In `testing`/`browser-testing`, `/localization/posts` uses Italian; `/admin/posts` remains English. Both Panels reuse the
existing records, policies and Resource implementations. The Italian Panel also exposes
Extended posts, Related tables, Notes, Comments, attachments and the Dialog/panel examples.
See the [package localization guide](../../../packages/laraloop/docs/localization.md#localization).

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
- Italian fixture (testing/browser-testing only): `http://127.0.0.1:8011/dashboard-it/dashboard`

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
from `description`. OperationsSeeder descriptions contain six words; the integrated demo uses its own shared descriptions. **Test queued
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

### Temporal primitives

Admin → **Primitive posts** (`/admin/primitive-posts`) includes Published on, Published at,
and Opening time in Create/Edit, the existing Edit Dialog/panel, Table and Detail.
Published at uses Europe/Zurich, seconds, 24h time and adaptive-bottom-sheet with 15-minute
suggestions; Opening time hides seconds and keeps adaptive-native. Unchanged saves retain
stored seconds. The server interprets application storage with its existing timezone; no
`.env` change is needed. PowerSearch includes day, second and minute filters respectively.

FoundationSeeder adds fixed temporal values to existing posts: #1 is `2026-11-03 23:07:45`
in application storage (`4 November, 00:07:45` in Zurich); #3/#4/#5 straddle `10:07:45` local.
Opening time #1/#3/#4 share `10:07` with different seconds, #5 is `10:08`, #6 midnight.
Other rows include null. PlaygroundDemoSeeder composes these values with the existing demos;
some integrated records have no Quantity and require that existing mandatory field before saving.
Run the additive migration only in the verified isolated environment for this delivery.

### Text and numeric filters

Admin → **Primitive posts** (`/admin/primitive-posts`) offers Title, Quantity and Rating
in Advanced search alongside the temporal filters. Free search targets title/description.
Title includes exact, partial, prefix, suffix and negative comparisons; Quantity is integer
with a minimum operand of zero; Rating permits decimals from zero through five and shows
`points` in the native editor. Two Quantity conditions can define an inclusive interval.
No custom filter renderer or new Panel is required.

Apply a filter, change its operator/value, reload and remove its token. A number restored
from the URL outside its constraint retains an editable token and a server error; malformed
values offer Reset criteria. NumberInput commits typed input on blur or Enter. The automated
Foundation fixture retains its known Quantity 0/2/10 and Rating null/0/1.3 examples; the
integrated PlaygroundDemoSeeder has its own varied data and keeps all the other demos.

Admin's Relations group also includes Relation posts, Tags and Authors. These reuse the
same English Panel, registered target Resources and demo login; see
[Relation Fields and readings](resources.md#relation-fields-and-readings) for paths and scenarios.
No additional Panel is needed for relation selection.

### Related Tags with Attach and Detach

Admin → **Relation posts** (`/admin/relation-posts`) → View → **Tags** provides the
many-to-many Related table. In the integrated isolated demo, **D Attach review** starts
with Catalog tag 01/02, **E Shared tags** shares 01 and has 03, and **F Empty tags** has none.
Attach opens a searchable, sortable, paginated candidate table; choose across pages and
confirm, or cancel without changes. Detach is available in row and bulk actions and never
deletes a Tag. View navigates to the ordinary Tag Detail.

`BelongsToManyRelationsSeeder` adds 24 Catalog tags and these three parents independently
of the Relation Fields fixture. It is composed into `PlaygroundDemoSeeder`; the demo login
is unchanged. See [isolated testing](testing.md) before resetting disposable data.

### HasMany association demo

Admin → Relation posts includes Comments/Notes alongside Tags. **G Associate review** has
initial members, **H Association source** supplies transferable records, and **I Empty
associations** starts empty. Notes includes free records and a free-only Associate action.
Comments uses the existing `moderation` registration; its index filter does not restrict
the candidate catalog. No additional Panel or schema migration is needed.

Use `HasManyAssociationsSeeder` for the dedicated journeys and restore `PlaygroundDemoSeeder`
for review, following [the isolated environment guide](testing.md). Sign in at
`http://127.0.0.1:8011/login` as `editor@example.test` / `password`, then open
`http://127.0.0.1:8011/admin/relation-posts`.

## Temi del Panel

- `/admin/posts`: Neutral predefinito, senza override PHP.
- `/auth/login`, `/auth/forgot-password`, `/auth/posts`: Petrol, scelto da `AuthenticationPanel::theme()`.
  Le sottoclassi Dashboard, Notifications, Operations e Account ereditano Petrol; i relativi
  menu/Dialog/Drawer/sheet seguono lo stesso tema.
- `/account-custom/account`: `app:ocean`, derivato dall'export compilato Petrol con radius
  container di 16px. Appearance offre Sage e Ocean. «Panel default» ripristina il tema configurato.

`resources/js/laraloop.tsx` registra il tema custom. La skin si salva nel browser per utente.
Light/Dark/System si applica subito e si conserva sul dispositivo per Panel.
[Preview di Appearance e verifiche](../../../specs/057-account-appearance/review.md).
