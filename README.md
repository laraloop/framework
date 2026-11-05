# Laraloop PHP package

Define administration resources in PHP and render them through Inertia and Astryx.
The Foundation supports Index, Create, Detail and Edit, with Laravel validation and policies.

## Tokenizer and readonly presentations

`Tokenizer` edits an ordered list of distinct strings using local suggestions. Codes stay
separate from labels (including code `"0"`); `hasCreate()` also permits nonempty free text.
It uses the ordinary Form validation/fill cycle, including Resource pages and dialogs:

```php
use Laraloop\Forms\Fields\Tokenizer;

Tokenizer::make('channels')->options(['web' => 'Web', 'email' => 'Email', '0' => 'Other'])
    ->rules(['nullable', 'max:5']);
Tokenizer::make('keywords')->options(['review' => 'Review'])->hasCreate()
    ->description('Choose or create a keyword.')->rules(['nullable', 'max:8']);
```

Use an Eloquent `array` cast. Initial null is shown as `[]`; clearing saves `[]`.
An explicitly nullable request can save null. Missing or nonparticipating Fields do not
reset the model. Invalid stored lists raise an explicit Field error; invalid requests produce
Laravel errors on the Field key. No coercion, splitting or deduplication is performed.
The native control owns local search, creation trim and accessible feedback; no remote
lookup or creation of related records is involved.

The matching `Column` and `Entry` classes read Eloquent values independently of the Form:

```php
use Laraloop\Tables\Columns\{BadgeColumn, LinkColumn, ImageColumn, TimestampColumn};

BadgeColumn::make('status')->options(['draft' => 'Draft', 'published' => 'Published'])
    ->variant(fn ($value, $record) => $value === 'published' ? 'success' : 'neutral')
    ->icon(fn ($value, $record) => $value === 'published' ? 'laraloop:view' : null);
LinkColumn::make('title')->url(fn ($value, $record) => '/posts/'.$record->getRouteKey())
    ->openInNewTab();
ImageColumn::make('image_url')->alt('Landscape')->imageWidth(96)->ratio(2)->fit('contain')
    ->width(200);
TimestampColumn::make('created_at')->format('auto')->isLive()->autoThreshold(604800);
```

Use `BadgeEntry`, `LinkEntry`, `ImageEntry`, `TimestampEntry` from `Laraloop\Details\Entries`
for the same presentation in Details. `Badge` and `Link` support `formatUsing($value, $record)`;
the formatter takes precedence even on null. Otherwise scalar/Stringable text is supported;
Badge options map codes to labels. Badge variants are nonempty names from the extensible
Astryx theme, and icons use its existing catalog. Register custom theme variants in the host.

Link defaults to the attribute as its URL; Image defaults to the attribute as its source.
`url()`/`src()`/`alt()` accept constants or callbacks receiving the original value and record.
Final URLs must be absolute HTTP(S) or root-relative paths starting with a single `/`.
Queries and fragments are allowed; literal whitespace/control characters, backslashes,
protocol-relative URLs and other schemes are rejected before serialization. Encode path
spaces in the host. This check makes no network requests. Empty/null URL or image source is
absent; a Link without text has a placeholder and one without a URL displays ordinary text.
`openInNewTab()` uses the native accessible external-link behavior; links never infer Inertia
navigation or trigger a Table row Action.

Images are readonly: no upload, storage disk, proxy, fullscreen or custom failure handling.
`imageWidth` defaults to 96 positive pixels, independently of Column `width`/`minWidth`;
`ratio` defaults to 1 and must be finite/positive. `fit` accepts `cover` (default), `contain`
or `center`. Alt defaults to empty; absent sources render the ordinary placeholder.

Timestamp reads DateTime/Carbon objects and complete Eloquent date-time strings (years
0001–9999); strings without offsets use `app.timezone`. It serializes ISO with offset and
milliseconds without changing the model. Null is a placeholder; Unix numbers and date-only
strings are not accepted. Native Astryx formats are `relative`, `relative_short`, `auto`,
`date`, `date_long`, `date_weekday`, `date_time`, `time`, `system_date`, `system_date_time`,
`system_time`, `unix_seconds`. Defaults: `auto`, `hasTooltip(true)`, `isLive(false)` and
604800 seconds. `autoThreshold(0)` is valid. The browser/provider owns locale, local time,
relative text, hover and live updates; no HTTP polling is added. Existing Date/DateTime
presentations keep their server formatting and explicit timezone API unchanged.

## Panel navigation

A Panel needs only its existing `resources()` definition. Dashboard, when enabled, appears first;
a translated **Resources** group contains the remaining authorized Index links. Empty groups are
omitted. A Resource's registration key identifies the active page, including its Detail and Form.

Customize only the destinations you want to organize. This does not register Resources again:

```php
use Laraloop\Navigation\NavigationItem;
use Laraloop\Navigation\NavigationSection;

public function navigation(): array
{
    return [
        NavigationSection::make('content')->label(__('Content'))->items([
            NavigationItem::resource(PostResource::class),
            NavigationItem::resource(CommentResource::class)->label(__('Discussion')),
        ]),
        NavigationItem::make('host')->label(__('Open host'))->url('/host'),
    ];
}

public function switchablePanels(): array
{
    return [AdminPanel::class, EditorialPanel::class];
}

public function homeUrl(): string
{
    return url('/'.$this->path().'/dashboard'); // This Panel enables Dashboard.
}
```

Unassigned Resources still follow in **Resources**. `navigation()` accepts Sections and standalone
Items in order, evaluated in the current request. A Section contains only Items, without nested
Sections. Link and Section labels default to their local key; explicit labels must not be empty.
Icons use the existing catalog through `icon('app:icon')`. Custom links without an explicit icon
use `laraloop:external-link` (Lucide ExternalLink), including in the collapsed sidebar.
Links require a non-empty URL and
load a complete document in the same tab. Their permissions remain the host's responsibility.

`NavigationItem::resource(PostResource::class, registration: 'archived')` selects an existing
named registration; omit the name only when the class is unambiguous. `label()` and `icon()`
override menu presentation only. A Resource Item cannot set `url()`. Missing, ambiguous or
repeated Resource references, repeated link/Section keys and nested Sections are configuration
errors, even for denied destinations. `viewAny` still filters explicit Resource Items. The menu
never changes the registration's common/index query or replaces route authorization.

The TopNav uses `Panel::icon(): ?string`, default `laraloop:layout-panel-left` (Lucide
LayoutPanelLeft). Return another catalog key to customize it, or `null` to omit the Panel icon
in both heading and menu. Resource icon defaults remain separate.

`switchablePanels()` defaults to `[]` and names already registered Panel classes. Alternatives
must authenticate and pass `accessLaraloopPanel` with their own guard. The current Panel appears
once, without a link; it does not need `homeUrl()` merely to display itself. Every other allowed
destination must define an explicit home. Duplicate, missing or ambiguous Panel references are
configuration errors. Declare the reverse list on the other Panel when users need to return.
The menu is omitted when there is no allowed alternative. Each change loads a new document;
sidebar and color-mode preferences stay scoped to their Panel.

Internal Dashboard/Resource links continue to use Inertia. The command palette projects only
these pages from the same ordered navigation tree, excluding custom links; Account remains
available separately. No additional frontend registration or navigation store is required.
Try the [Panel navigation demo](../../apps/playground/docs/panels.md#panel-navigation-demo).

## Global search

Protected Panel pages provide a native CommandPalette through the Search icon or Cmd/Ctrl+K.
Dashboard, authorized Resource Index pages and an enabled Account are searchable locally.
Record search is opt-in, independent of Table search, filters and `indexQuery()`:

```php
use Laraloop\Search\GlobalSearch;

public function globalSearch(): ?GlobalSearch
{
    return GlobalSearch::make()
        ->searchable(['title', 'slug'])
        ->limit(5)
        ->descriptionUsing(fn (Post $record): ?string => $record->slug);
}
```

Use non-empty lists of direct text column names. The Resource's existing `recordTitle()` and
icon present each authorized result; no frontend registration is needed. When no Resource icon
is configured, sidebar and palette use the catalog's `laraloop:table-2` fallback. The default method
returns `null`, the default limit is five candidates, and descriptions are optional plain text.
The common registration query preserves Eloquent scopes, eager loading and ordering; group
host `orWhere` conditions as usual. `viewAny` precedes record queries and `view` precedes result
presentation. Denied candidates are not replaced by scanning more records.

The Panel endpoint `GET /{panelPath}/_search?q=...` accepts up to 500 characters and starts record
search after two trimmed characters. `%`, `_` and `!` are literal text. SQL collation determines
case/accent matching. Results open the ordinary Detail URL with the registration and native route
key, independently of ViewAction placement. This is a short candidate list, without totals,
pagination, ranking, relation search or a cache. `_search` is reserved as a Resource slug.

The palette uses a cancellable 150 ms debounce, retains local pages on read failure, and closes
on navigation. An empty list shows the native loading message while a search is pending;
“No results” is shown only after completion. A failed read replaces the empty message when no pages match; otherwise a
native footer notice accompanies the still-selectable local pages. Cmd/Ctrl+K ignores typing surfaces and an already open modal. Existing navigation
and dirty-form behavior remain unchanged. Try the [isolated search demo](../../apps/playground/docs/panels.md#global-search-demo).

## Host integration

The package targets PHP 8.3 and Laravel 13. Its service provider is discovered by Laravel.
For the complete working installation, follow the [Playground guide](../../apps/playground/README.md).
Composer uses a local path repository there; no private registry or release has been published.

Define a `Laraloop\Resources\Resource` with protected static `$key`, `$slug` and `$model`,
and implement `label(): string`, `table(): Table`, `form(FormContext $context): Form` and
`detail(): Detail`. See the complete [PostResource](../../apps/playground/app/Laraloop/Resources/Posts/PostResource.php).
The surfaces are independent:

```php
use Laraloop\Forms\Fields\{Checkbox, Date, Select, Text};
use Laraloop\Forms\{Form, FormContext};

public function form(FormContext $context): Form
{
    return Form::make()->schema([
        Text::make('title')->label(__('Title'))->rules(['required', 'max:200']),
        Select::make('status')->label(__('Status'))
            ->options(['draft' => __('Draft'), 'published' => __('Published')])
            ->rules(['required']),
        Date::make('published_on')->label(__('Published on'))->rules(['nullable']),
        Checkbox::make('is_featured')->label(__('Featured')),
    ]);
}
```

`Table::make()->columns([...])` accepts `TextColumn`, `NumberColumn`, `DateColumn` and `BooleanColumn` from
`Laraloop\Tables\Columns`. `Detail::make()->schema([...])` accepts the corresponding
`TextEntry`, `NumberEntry`, `DateEntry` and `BooleanEntry` from `Laraloop\Details\Entries`.
Text and Date presentations accept `formatUsing(fn ($value, $record): ?string => ...)`.
Date preserves its separate canonical `YYYY-MM-DD` value. Null is presented as an em dash;
booleans are localized text. Presentation does not change sorting or authorization.

Define a `Laraloop\Panels\Panel` with static `$key`, `$path`, optional `$guard` (default `web`),
and `label()` / `resources()` methods. Register it in the host provider. This example assumes
your host defines `App\Laraloop\AdminPanel`; the Playground uses its own
[demo Panel](../../apps/playground/app/Laraloop/Panels/Demo/AdminPanel.php):

```php
use App\Laraloop\AdminPanel;
use Laraloop\Panels\PanelRegistry;

public function boot(PanelRegistry $panels): void
{
    $panels->register(AdminPanel::make());
}
```

`Panel::locale()` defaults to `config('app.locale')` and may be overridden. Labels and surfaces
are resolved during the request, after the panel locale is activated. Registration only reads
structural metadata; do not capture an authenticated user in `resources()` during boot.

## Panel authentication

Authentication uses Laravel session guards; access still requires the `accessLaraloopPanel`
Gate and the Resource policies. Existing Panels keep host authentication by default.
To opt in, configure the Panel class and declare its home explicitly:

```php
class AuthenticationPanel extends \Laraloop\Panels\Panel
{
    protected static string $key = 'app:panel:auth';
    protected static string $path = 'auth';
    protected static string $guard = 'web';
    protected static bool $login = true;
    protected static bool $passwordReset = true;
    // protected static ?string $passwordBroker = 'users';

    public function label(): string { return 'Administration'; }
    public function homeUrl(): string { return url('/auth/posts'); }
    public function resources(): array { return [PostResource::make()]; }
}
```

Register the Panel in `PanelRegistry` as above. Login and recovery default to `false` and
can be enabled independently. The broker defaults to `auth.defaults.passwords`, independently
of the guard. Configure providers, brokers and mail transport using Laravel's normal settings.
`homeUrl()` is required when using package login; the base implementation throws when used,
so existing host Panels need no new method. Login consumes only a local `url.intended`, or
returns to this home, and regenerates the session. A successful login does not grant Panel access.

Enabled routes are GET/POST `/auth/login`, POST `/auth/logout`, GET/POST
`/auth/forgot-password`, GET `/auth/reset-password/{token}?email=...` and POST
`/auth/reset-password`. Route names use `laraloop.{panel-key}.auth.{operation}`.
Resource slugs `login`/`logout` are reserved when login is enabled, and
`forgot-password`/`reset-password` when recovery is enabled. Registration rejects collisions.
GET logout does not sign anyone out. Authenticated users cannot submit another identity through
these forms; package login checks Panel access and returns them home. Logout remains available
when Panel access has been revoked.

For an existing host login, leave `$login = false` and optionally override these methods:

```php
public function loginUrl(): ?string { return route('login'); }
public function logoutUrl(): ?string { return route('logout'); }
```

The generated Panel login takes precedence when enabled. Otherwise, `loginUrl()` precedes
Laravel's current guest redirect callback; there is no hardcoded `/login` fallback. Recovery
without package login requires a resolvable host login destination before a link is sent.
Logout uses the package route when enabled, otherwise `logoutUrl()`; with neither, the shell
shows no logout command. Host endpoints belong to the same web application/session, not an SSO
protocol. The shell posts a normal CSRF-protected form, so a host endpoint may return Blade.
After recovery the host login should display Laravel's `session('status')` flash message.

Recovery requires an Eloquent authenticatable model implementing `CanResetPassword` and
supporting Laravel notifications, normally through `Illuminate\Notifications\Notifiable`.
No Laraloop User or authentication tables are introduced. The native broker owns token creation,
throttling, expiry and consumption. The reset callback hashes the password, renews the remember
token, checks that Eloquent save succeeds and emits `PasswordReset`. It does not log the user in.
The existing Laravel token/session sharing rules apply across Panels using the same services;
this does not promise concurrent-reset guarantees beyond the broker or revoke every device.

The package sends its own per-instance notification through the broker callback and emits
`PasswordResetLinkSent` after delivery to the notification transport. It does **not** invoke an
host override of `sendPasswordResetNotification()` or modify native ResetPassword static callbacks.
The notification body uses `laraloop::messages` EN/IT with normal Laravel overrides, the Panel
locale and the selected broker's expiry (Laravel's 60-minute default when `expire` is absent or
null). The native Laravel mail template's link help and footer use standard JSON translations:
the package supplies Italian defaults, and the host's `lang/it.json` takes precedence. These
native keys are shared with other Laravel notifications rendered by the host, not scoped to
Laraloop. Reset links use the configured `app.url` origin, not an arbitrary Host header; configure
the host's trusted hosts and application URL correctly. No queue is imposed.
Other user persistence providers and real mail transports require their own qualification.

Each login, recovery and reset POST allows five submissions per minute, keyed by operation,
guard/broker, normalized email and IP. Panels sharing a service share the limit. Throttling is a
normal translated form error with retry headers; broker throttling remains separate. Recovery
always confirms the same public result for sent, unknown-account and broker-throttled requests.
Transport exceptions remain failures. Laravel validates input and `Password::defaults()` controls
new password strength. Validation translations remain the host's Laravel catalogs.

Auth pages use the compiled Inertia/Astryx bootstrap, with no Resource schema or extra host setup.
Auth/protected/Panel boundaries restart the document through Inertia's version protocol. JSON
Dialog/lookup requests still receive 401/419 and never replay a write. Password fields use native
autocomplete, have no Inertia remember key and clear after submission; Laravel's standard secret
field exclusions prevent password flash. Registration, MFA, remember-me and inline account
creation are outside this API. Personal settings use the separate Account opt-in below.

## Account Settings

Account is opt-in and independent of package login. Return an Account definition from the Panel:

```php
use Laraloop\Accounts\Account;

public function account(): ?Account
{
    return Account::make();
}
```

This adds a translated Account link to the TopNav. `/account` redirects to the first declared
Form; `/account/{form}` shows only that Form. Defaults are Profile (Name/Email) and Password.
All reads and writes use the Panel guard's authenticated Eloquent user and Panel Gate, never a
submitted user ID. The `account` Resource slug is reserved only when Account is enabled. No User
Resource, package user table or migration is required.

Override `forms(FormContext): array` to declare an ordered collection:

```php
use App\Models\User;
use Laraloop\Accounts\{Account, AccountForm, ProfileForm, PasswordForm, LanguageForm};
use Laraloop\Forms\{Form, FormContext};
use Laraloop\Forms\Fields\Text;

final class AppAccount extends Account
{
    public function forms(FormContext $context): array
    {
        return [
            ProfileForm::make(),
            AccountForm::make('work')->label(__('Work'))
                ->form(Form::make()->maxWidth(null)->schema([
                    Text::make('company')->label(__('Company'))->rules(['nullable', 'max:255']),
                ]))
                ->saveUsing(function (User $user, array $data): bool {
                    if (array_key_exists('company', $data)) {
                        $user->company = $data['company'];
                    }
                    return $user->save();
                }),
            PasswordForm::make(),
            LanguageForm::make(),
        ];
    }

    public function locales(): array
    {
        return ['en' => 'English', 'it' => 'Italiano'];
    }
}
```

Return `AppAccount::make()` from the Panel. The host owns the `company` and nullable `locale`
attributes. The collection must be a nonempty list, with unique keys matching `[a-z][a-z0-9-]*`.
Custom definitions require a nonempty label, a Form and a save callback. The callback receives
the current authenticated model and only validated Field data; it owns persistence entirely.
There is no implicit fill or save. Return `true` only after success, `false` for a failed save,
or throw Laravel `ValidationException` for field errors. False saves do not produce success feedback.

`ProfileForm`, `PasswordForm` and `LanguageForm` keep their fixed keys and commands. Their
`form(Form)` and `label(string)` can be customized; `saveUsing()` is rejected. Omitting a
Form removes its GET/PATCH access (404), as does an unknown key. Defaults and custom Forms
share the same generic controller and `laraloopAccount` error bag.

Definitions receive an edit FormContext with user, Request and Panel, without Resource/Relation.
Existing Fields, compatible extensions and layouts are reused, including root Tabs local to the
active Form. Resource-dependent BelongsTo lookups and CRUD `Form::actions()` are rejected.
There are no schema merges, handler registries or automatic custom persistence.

`locales()` defaults to `[]`: Language is omitted and no locale attribute is read or written.
A nonempty map adds Language to the default collection. An explicit collection can omit
Language while retaining the user preference. An included LanguageForm requires offered locales
and a `locale` Field; only offered codes can be saved, even with a customized schema.
The effective locale is an allowed user preference, otherwise `Panel::locale()`; invalid stored
preferences are not rewritten on reads. The initial Select uses an allowed preference or offered
Panel fallback, otherwise stays unselected. Other Panels apply the preference only if they offer it.

Navigation uses native Astryx Tab links and Inertia GET visits. Only the active Form is serialized
and mounted. Leaving a Form discards drafts and errors; no prompt or draft cache is added.
PATCH returns to the same Form, preserving values on validation errors and confirming defaults
after success. Language feedback uses the saved locale. `maxWidth(null)` imposes no additional
width limit; a positive integer sets that Form's limit. Password inputs are cleared after each
completed submission, including validation errors.

Profile validates and fills only declared participating Fields. For `MustVerifyEmail` users,
changing `getEmailForVerification()` calls `markEmailAsUnverified()` as the save operation, then
sends the native verification notification only after success. Unchanged email or users without
that contract do not trigger verification. The host must supply its verification routes and mail
services. Failed saves never produce success or dependent notification/token effects; later
transport/broker errors follow Laravel, with no distributed rollback or automatic retry.

Password always requires the current credential on the Panel guard, a new string satisfying
Laravel `Password::defaults()`, and matching confirmation, even if its schema is replaced.
Additional schema rules also apply. It saves only `Hash::make()` of the new password at the model's
`getAuthPasswordName()` attribute; extra schema Fields are not filled into the model. After save,
`CanResetPassword` users have their token deleted through the Panel's configured native Laravel
password broker. Configure a broker matching the user provider even if package recovery is off.
This is not a token reset and emits no `PasswordReset` event or additional device/session revocation.

The ordinary Field catalog now includes `Laraloop\Forms\Fields\Password`:

```php
Password::make('current_password')->autocomplete('current-password');
Password::make('password'); // new-password autocomplete by default
```

Password uses native Astryx TextInput, shared label/description/labelTooltip/validation metadata,
and a structural string rule. It never reads the model attribute for presentation and always
serializes an empty initial string, including explicit initial values. It does not hash on fill;
a Resource use needs appropriate host persistence. Account's three standard password inputs start
empty, clear after each submission (including validation failure), and are not flashed or remembered
in frontend history/storage. Arbitrary custom secret fields are outside this guarantee.

## Multiline text and numbers

The PHP runtime requires **ext-intl**. Verify it with `composer check-platform-reqs`
on the CLI and the PHP runtime serving the application.

```php
use Laraloop\Forms\Fields\{Textarea, Number};
use Laraloop\Tables\Columns\NumberColumn;
use Laraloop\Details\Entries\NumberEntry;

Textarea::make('description')->rows(4)->rules(['nullable', 'max:2000']);
Number::make('quantity')->integer()->min(0)->rules(['required']);
Number::make('rating')->min(0)->max(5)->step(0.5)->rules(['nullable']);
NumberColumn::make('quantity')->sortable();
NumberEntry::make('rating')->formatUsing(fn ($value) => $value === null ? null : $value.' / 5');
```

Textarea uses Astryx TextArea, preserving newlines and common field metadata, participation
and server errors. `rows()` must be positive (default 3). Rules do not become a browser
`maxLength`; server validation remains authoritative.

Number uses Astryx NumberInput with its native draft, clear, blur and Enter behaviour.
Values are `number | null`: zero is a value, while a cleared nullable field is `null`.
PHP preparation accepts finite integers, floats and canonical numeric model strings,
including Eloquent decimal casts; localized numeric strings are not a PHP data format.
The Form domain is −9007199254740991 to 9007199254740991, with ordinary floating-point
precision, not arbitrary-precision decimal arithmetic.

`integer()` defaults to true when called; the default field is decimal. `min()`/`max()`
accept finite numbers or `null` to remove a bound. Their final interval must be nonempty,
including at least one integer in integer mode. `step()` is positive and finite (default 1).
It controls native increments, **not** a `multiple_of` rule: step 0.5 still allows 1.3.
Add `multiple_of:0.5` explicitly if required. The Laravel validator runs numeric and
application rules alongside field-local checks for integral values, bounds and the finite
safe domain. Numeric comparisons avoid float-to-string rounding; integer strings retain
Laravel's accepted syntax. Submitted values are not corrected before validation or replaced
in the validated output. Add `required` or `nullable` for application intent. Page Forms, Dialogs, panels and Action parameters
share these rules and the existing save path.

NumberColumn and NumberEntry format finite values on the server with Laravel Number,
the request locale and at most 15 fractional digits, without padding trailing zeroes.
Zero renders as zero; null uses the existing absence marker. Values beyond 15 fractional
digits may round for display. This is ordinary localized reading, not exact currency or
arbitrary-precision formatting; the Form's JavaScript range restriction does not apply
to server-rendered text. `formatUsing()` receives the original Eloquent value and model
before default formatting. Sorting still uses the database attribute.

## Resource configuration and access

Each `PostResource::make('default')` returns an independent `ResourceConfiguration`.
Use `routeSlug('other-posts')` to change its URL segment. Within a panel, registration keys
and slugs must be unique. Primary keys are explicit strings in the class, not inferred at runtime.

```php
PostResource::make()
    ->query(fn ($query, $request) => $query->where('user_id', $request->user()->id))
    ->indexQuery(fn ($query, $request) => $query->where('status', 'published'));
```

Callbacks mutate the supplied Eloquent builder; return values are ignored. The common callback
runs first, then the Index callback for lists only. Each setter replaces the callback of its
own scope. To provide reusable defaults, subclass `ResourceConfiguration`, override protected
`setUp(): void`, and assign its class to the resource's protected static `$configuration`.
Fluent overrides run after `setUp()` and can remove a default constraint.

The host defines the `accessLaraloopPanel` Gate ability with the panel argument and an Eloquent
policy for each resource model. Missing panel ability or missing model policy denies access.
Every endpoint checks `viewAny`; a missing `viewAny` method on an existing policy defaults to
allow only when Gate has no decision. Missing `view`, `create` and `update` methods deny their
operations. Explicit Gate/policy decisions are preserved. Common query scope and operation
permissions are separate; Index restrictions do not restrict direct Detail/Edit URLs.

The generated endpoints are `GET/POST /{panel}/{resource}`, `GET .../create`,
`GET .../{record}`, `GET .../{record}/edit`, and `PATCH .../{record}`.
Record lookup uses the Eloquent route key inside the common query. Lists paginate 25 records by default
with the primary key appended as a stable ordering criterion. Delete, Restore and ForceDelete use
the shared POST Action endpoint, rather than separate CRUD deletion endpoints.

## Structured Detail and HasMany relations

`Detail::schema()` is the only Detail composition API, including flat lists. It accepts Entry,
`Laraloop\Layouts\Section` and `Laraloop\Layouts\Grid` nodes in declaration order:

```php
use Laraloop\Details\Detail;
use Laraloop\Details\Entries\{TextEntry, DateEntry};
use Laraloop\Layouts\{Grid, Section};

public function detail(): Detail
{
    return Detail::make()->schema([
        Grid::make()->columns(['minWidth' => 320, 'max' => 2])->schema([
            Section::make('content')->label(__('Content'))
                ->description(__('Post information'))
                ->schema([TextEntry::make('title')->label(__('Title'))]),
            Section::make('publication')->label(__('Publication'))
                ->schema([DateEntry::make('published_on')->label(__('Published on'))]),
        ]),
    ]);
}
```

Every schema must be an ordered list. Entry keys are unique throughout the Detail; Section keys
are nonempty and unique among sibling Sections. Grid defaults to one column: a positive integer
is fixed. Responsive columns accept positive finite `minWidth`, optional positive integer `max`,
and optional `repeat: 'fill' | 'fit'`. Detail preserves native `stretch` alignment unless explicitly
configured with `align('start' | 'center' | 'end' | 'stretch')`.
Section/Grid can be nested. Unsupported nodes and invalid declarations fail with configuration
errors; no Form changes or universal schema engine are introduced.

Consecutive Entry nodes form a semantic MetadataList. Flat labels sit beside values on desktop
and above them on mobile; labels inside Section/Grid sit above values. A Grid child owns one
cell. Section uses native Card/Section/Heading/Text. The Entry contract and registry remain the
same for built-in and custom renderers; `DetailData.schema` distinguishes layout `kind` from
Entry renderer `type`.

Declare related lists on the parent Resource:

```php
use Laraloop\Relations\HasMany;
use Laraloop\Tables\Table;

public function relations(): array
{
    return [
        HasMany::make('comments')->label(__('Comments'))
            ->resource(CommentResource::class, registration: 'moderation')
            ->table(fn (Table $table): Table => $table
                ->defaultSort('created_at', 'desc')
                ->pagination(default: 10, options: [10, 25, 50]))
            ->query(fn ($query, $request) => $query->where('approved', true)),
    ];
}
```

The named model method must return Eloquent HasMany with the target Resource model. Its name is
one PHP identifier and URL segment; `edit` is reserved. Duplicate declarations are errors.
The child must already be registered in the same Panel. Its exact class plus optional registration
name resolves the existing configuration; missing or ambiguous references fail, including a
`default` registration alongside another. `relations()` defaults to an empty array.

Without `table()`, the child Resource supplies the Table. A Table replaces it, or a callback
receives a local Table and returns the configured Table. Setters replace earlier values; columns
are not merged by key. Declare fresh definitions rather than retaining mutable request state.
The local query callback mutates its supplied builder; its return value is ignored.

The query starts from the native Eloquent relation builder. The registered child's common query
callback runs first, followed by the optional local callback; child `indexQuery()` is not inherited.
Native relation constraints, eager loading, `withCount()` and explicitly removed global scopes
are preserved on that builder. Record lookup adds the requested route key condition directly
to the configured common query; links use route keys.

Resource `query()`, `indexQuery()` and HasMany `query()` callbacks are general Eloquent
customizations. Group `orWhere` clauses yourself so they respect the other query conditions,
including when defining the model's relationship method:

```php
->query(fn (Builder $query) => $query->where(function (Builder $query) {
    $query->where('status', 'published')->orWhere('is_featured', true);
}))
```

Laraloop does not rewrite ungrouped OR clauses or reconstruct builders from ID subqueries.
This does not change the grouping of conditions generated internally for Table search/filters.

`GET /{panel}/{resource}/{record}/{relation}` repeats Panel access, parent `viewAny`/common
query/`view`, then child `viewAny`. A child denial hides its tab; direct requests repeat the
check. Row links come from the effective Action definitions described below.
A denied row-level `view` does not remove a row from an otherwise authorized SQL list.

Details and relation tabs navigate with Inertia and load only the active surface. Related tables
accept the same `filters`, `sort`, `page` and `per_page` criteria as Index, using the effective
Table inherited or configured on HasMany. Search, filters and View options reuse the Index controls.
Unknown parameters are ignored and not propagated. Invalid supported criteria return
a contextual empty state without child list/count queries; Reset criteria opens that relation's
base URL. Valid empty lists have distinct feedback. Tab changes restart defaults; changing sort
or page size resets page 1, while pagination preserves the criteria. History/reload follow URLs.
The shared header keeps parent actions with `detail` origin: ordinary commands return to the
canonical Detail and explicit application redirects still win.

### Related Create, View and Edit

A HasMany uses the effective child Table, including its standalone, row and bulk groups.
Customize each group independently through `table()`; replacing a group never changes the
others. A replacement Table starts with empty groups. Related supports Create/View/Edit presets
and record/bulk commands, plus the explicit Associate preset described below. Generic standalone
commands and generic links are omitted equally from reused and local Tables and from the child's
own Detail/Edit headers.

```php
use Laraloop\Actions\ViewAction;
use Laraloop\Tables\Table;

HasMany::make('comments')->resource(CommentResource::class);
HasMany::make('unreviewedComments')->resource(CommentResource::class)
    ->table(fn (Table $table): Table => $table
        ->standaloneActions([])
        ->rowActions([ViewAction::make()])
        ->bulkActions([]));
```

Create appears in the relation toolbar, below the parent's tabs. View/Edit use the shared row
renderer. The child Detail and Edit Form declare their own actions independently: a View-only
Table does not remove Edit from the child's Detail. The parent header uses its own Detail and
ordinary endpoints. Hiding a preset never denies its endpoint; direct requests repeat scope
and policy checks. Record commands use the group of their actual origin: the effective Table,
the child Detail, or its Edit Form built with the authorized persisted record and relation.

Nested routes extend `/{panel}/{resource}/{record}/{relation}` with `/create`,
`/{relatedRecord}` and `/{relatedRecord}/edit`; POST to the base creates, PATCH to the child
updates. Existing Resource forms and Detail are reused. Save produces `Saved` feedback and
returns to the relation's base URL, as do cancel/back links. List criteria are not carried into
CRUD URLs; the relation reopens with its defaults. Ordinary CRUD redirects stay unchanged.

All paths require Panel access, parent list/view access and child list access. Create additionally
requires child `create` and the parent's `add{ChildModel}` decision; it does not require parent
`update`. View/Edit require the child's `view`/`update` respectively; Edit does not additionally
require child `view`. See the BelongsTo section for the same addition rule in ordinary forms.

The server fixes the parent through the native Eloquent relation, including when the form has
no inverse field or a client forges/omits its value. Matching inverse BelongsTo fields stay in
the schema, selected and disabled. Matching uses foreign/owner/local keys and compatible parent
model, table and connection, including parent subclasses; other BelongsTo fields remain ordinary.
Create verifies the fixed parent against the inverse field's candidate scope before showing the
form and again before saving. Edit preserves the existing parent. Validation, fill and save stay
in the common form pipeline; reading conditions do not become write defaults.

Contextual field lookup uses `/_fields/{field}/options`, with `operation` and (in Edit)
`related_record`. The fixed inverse returns no candidates after authorization. Generated
`links.back` and URLs keep the relation origin without a client store. Contextual child Detail
does not expose a second level of relation tabs. Standalone commands, generic links and inline
creation remain outside this capability.

### Related commands

Bulk actions use the same definition, form, dialog, selection and executor as Index, through
contextual `GET /{record}/{relation}/_actions/{action}/form` and
`POST /{record}/{relation}/_actions/{action}` routes. The payload keeps `origin.page: index`;
its validated criteria operate on the native relation builder, common Resource query and local
HasMany query, never `indexQuery()`. The server provides contextual URLs in `relation.bulkActions`.
An override removing an action also makes that Related command endpoint unavailable.

Both preparation and execution recheck Panel access, parent `viewAny`/`view`, child `viewAny`
and each applicable child's command policy. They do not require parent `update` or `add{Model}`.
Explicit IDs must belong to the filtered relation before applicability or policy skips. Global
selection includes every matching page minus exclusions. Success resets selection and returns
to the same relation with validated criteria; explicit callback redirects still win. CRUD keeps
its simpler canonical-tab return.

Record commands use those same endpoints with `target.kind: record`, the child's string route key
in `target.recordKey`, and `origin.page: index`, `detail` or `edit`. The child is resolved once
through the native relation, common Resource query and local HasMany query; list filters and
`indexQuery()` do not restrict it. Detail additionally requires child `view`; Edit requires child
`update` before constructing its FormContext. The command policy is checked separately, without
adding parent update/delete/add permissions. Action parameters never save unsaved CRUD inputs.

From a table, success returns with validated list criteria. From Detail/Edit, custom commands
return to their origin, Delete/ForceDelete return to the canonical relation tab, and Restore
returns to the same Detail. Validation/denial stays at the origin; explicit callback redirects
win. No arbitrary return URL or automatic recovery after custom parent/route-key changes is added.
Active children expose View/Edit/custom/Delete; trashed children expose View/Restore/ForceDelete.
State applicability precedes policy and is rechecked on submission. Native model events and vetoes
are preserved. A disabled unauthorized action never becomes visible in an inapplicable state.

The native nested Layout keeps the parent header/tabs above the Related heading, feedback and
toolbar, with an inner pagination footer. Only the inner content scrolls on desktop and mobile. Quick/advanced presentation is local; confirmed criteria survive bulk toolbar changes.
View options and selection are isolated by Panel, parent registration/key, relation and child
registration. No bulk actions means no selection checkboxes or selection toolbar.

Authorized Related Detail can read a trashed child. Edit/Update remain active-only, even when
the host query uses `withTrashed()`. Only SoftDeletingScope is removed for View and model-operation
presets that resolve trashed records; explicit WHERE
conditions, other scopes and native relation constraints remain authoritative.

## Related BelongsToMany: Attach and Detach

Declare `Laraloop\Relations\BelongsToMany` in `Resource::relations()` for an existing
Eloquent many-to-many relationship. This is distinct from the Form Field of the same name.
The target must be registered in the same Panel and use the parent's database connection.

```php
use Laraloop\Actions\{AttachAction, DetachAction, ViewAction};
use Laraloop\Relations\BelongsToMany;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Table;

public function relations(): array
{
    return [
        BelongsToMany::make('tags')->label('Tags')->resource(TagResource::class)
            ->table(fn (Table $table) => $table
                ->standaloneActions([
                    AttachAction::make()->primary()
                        ->table(Table::make()
                            ->columns([TextColumn::make('name')->sortable()])
                            ->searchable(['name'])->defaultSort('name')
                            ->pagination(10, [10, 25]))
                        ->query(fn ($query) => $query->where('active', true)),
                ])
                ->rowActions([ViewAction::make(), DetachAction::make()])
                ->bulkActions([DetachAction::make()->skipUnauthorizedRecords()])),
    ];
}
```

The Related page reuses its Table, filters, View Options and selection. Only View, Attach
and Detach are supported here; inherited unsupported actions and their row activation are
omitted. Direct requests to unsupported actions or contextual Create/Edit are rejected.
View always opens the target's ordinary Detail, even if its inherited declaration uses an overlay.
HasMany keeps its existing CRUD and custom Action behavior.

The default Attach table has one column using the target Resource's `recordTitle()` and
inherits only its declared searchable attributes. Override it with `table(Table)` for custom
columns, sorting and pagination. Filters, row activation and Action groups are rejected in
the picker. Column extensions and protected File/Image columns use their existing serializers,
registry and authorization, including when declared only in the Attach table.

Related reads and Detach use the cloned native relation, target common query and local
relation query. Attach uses the target common query plus `AttachAction::query()`, excluding
current pivot membership in SQL. Neither path inherits `indexQuery()`. Callbacks mutate the
supplied Eloquent builder and must group OR conditions; their return value is ignored.
Native relation reads retain pivot hydration, eager loading, counts and removed global scopes.

The Dialog selects explicit route keys across pages. Sort and page size preserve the choice;
applying search clears it. Cancel writes nothing and reopening starts empty. A failed submission
keeps the choice and criteria; success closes and refreshes the Related page. Selection is
independent of the underlying Table, with no global selection or nested resource dialogs.

Attach validates every submitted route key against the candidate catalog, maps it to the
relationship key and calls `syncWithoutDetaching` for new links only. Existing pivot attributes
remain unchanged. Detach resolves records in the parent's Related dataset and calls `detach`
with explicit keys; it never deletes the target models. Resolution, permissions and writes
run in one transaction on the parent connection, without Resource save hooks.

Both operations reuse the relationship permission matrix: for a Post–Tag pair, check
`PostPolicy::attachTag` / `TagPolicy::attachPost` or the corresponding `detach` methods.
A missing policy denies; a missing method on an existing policy allows unless Gate supplies
a denial. No update/delete fallback is added. Detach bulk blocks by default; the existing
`skipUnauthorizedRecords()` option excludes denied pairs and reports the count. An empty
authorized set is an error. Attach always validates the entire new selection.

## Resource icons and table presentation

Override the optional Resource method to add a navigation icon:

```php
public function icon(): ?string
{
    return 'app:posts';
}
```

The default is `null`. Register `app:posts` in `createLaraloopApp({ theme: { icons } })`, using
the same catalog as action icons. Authorized navigation retains its label in the collapsed sidebar.
The shared shell persists across Inertia visits within a Panel. Use document links between
Panels; the middleware also reloads the document for an Inertia visit across that boundary,
combining Panel identity with the native asset version. The destination runs its own bootstrap. Index, Detail, Related and Form keep header/footer visible
while their content scrolls, including mobile. Inertia restores native scroll regions through history.
Sidebar width (260px initially, 220–420px range) and collapse persist through Astryx per Panel.
The TopNav offers Light/Dark/System, stored locally per Panel; System follows OS changes live.
These are browser preferences, not account settings. Selected rows retain checkboxes and accessible
state without a dedicated selection background.

The Index and Related toolbar offers simple search, configured quick filters, **Advanced search** (native PowerSearch) and **View options**. Users can hide/show data columns,
move them with arrows, choose compact/balanced/spacious density and freeze the first visible
data column or the trailing action column. End is unavailable when there are no row commands. At least one data column remains visible. Selection and action columns stay outside
these settings; no action column is rendered when the current page has no visible row commands.
PHP column names such as `_actions` remain valid and retain their public cell/sort identity.

View settings stay local to the current Index across filters, sorting, pagination and commands.
Changing Resource or leaving the Index resets them; reload does too. No URL, database or storage
preference is added. On mobile, start sticky is suspended; the compact action column can
remain sticky. End sticky is suspended while the record panel is open. Preferences are retained.
Selection replaces the ordinary toolbar with a muted bulk band: commands on the left and
selection controls on the right, wrapping as space requires. PHP resolves each Action's
position independently of `iconButton()`. By default, the primary header Action stays inline;
secondary header Actions use **Actions**; bulk Actions are inline on desktop and in **Bulk actions**
on mobile; row View/Edit presets are inline on desktop, with other row Actions in **More actions**.
All row Actions default to the adaptive menu on mobile. Inline buttons preserve their configured
label/icon appearance; menu items always show a label.

Use `placement('inline' | 'menu', ?string $mobile = null)` on any Action to override position.
Omitting the mobile argument, or passing null, uses the desktop value; a subsequent call replaces
both values. For example, `->placement('inline', 'menu')` exposes a secondary header Action on
desktop, and `->placement('menu')` puts a row Action in the menu at either width. Primary header
Actions cannot use menu placement. Invalid values and primary/menu conflicts fail when the final
Action group is validated, regardless of setter order. Renaming View/Edit does not change their
defaults; a generic Action named `view` does not acquire navigation capabilities.

The desktop/mobile choice comes from AppShell. Order within each position and the primary's
header position are preserved. Many inline header/row Actions can exceed the available space;
choose menu placement for those configurations. There is no automatic overflow regrouping,
measurement or extra sticky-column correction. Bulk groups support native wrapping.
Selection hides all search controls; clearing selection restores them with the same applied criteria. View options remain local.

## Form composition

`Form::schema()` is the only Form composition API, for both flat fields and structured forms.
`Laraloop\Layouts` provides `Section`, `Card`, `Grid`, `Tabs`, `Tab` and `FormLayout`:

```php
return Form::make()->schema([
    Tabs::make('post')->schema([
        Tab::make('content')->label(__('Content'))->schema([
            Section::make('content')->label(__('Post content'))->schema([
                FormLayout::make()->direction('horizontal-labels')->schema([
                    Text::make('title')->label(__('Title'))->rules(['required']),
                ]),
            ]),
        ]),
        Tab::make('publication')->label(__('Publication'))->schema([
            Grid::make()->columns(['minWidth' => 220, 'max' => 2])->schema([
                Select::make('status')->label(__('Status'))->options([
                    'draft' => __('Draft'), 'published' => __('Published'),
                ])->rules(['required']),
                Date::make('published_on')->label(__('Published on'))->rules(['nullable']),
            ]),
            Checkbox::make('is_featured')->label(__('Featured')),
        ]),
    ]),
]);
```

Form, Section, Card and Grid accept fields and compatible containers. At most one Tabs group is allowed, directly at the Form root. Tabs accepts only Tab; no container or Tab can nest another Tabs. FormLayout accepts fields and nested FormLayout groups only. Field names are
unique throughout the complete definition, including excluded fields. Section/Tabs keys must
be nonempty and unique among siblings; Tab keys must be unique within their group.
Containers emptied by participation rules are omitted.

The payload has `schema`, flat `values` and `maxWidth`, with no `fields` alias. Field nodes add `kind: "field"`
to the existing FieldData; containers have their own `kind` and nested `schema`. Layout does
not prefix input or error names. Custom field renderers retain the same contract.

Resource and Action forms share the same composer. Page and Action parameter Forms use
Inertia `useForm`; Resource Forms in Dialog/panel use `useHttp` for their JSON transport.
Main tabs live in the container header, while the footer submit targets the same HTML form.
Tabs are local, keep inactive controls mounted but hidden, and make no request when changed.
After each failed submission, the first field error in schema order opens its tab and receives
focus. Error dots derive from the existing errors; manual tab changes remain free afterward.
Arrow keys move tab focus; Enter/Space activates the focused tab, following Astryx.

Consecutive ordinary fields use a native vertical FormLayout without an implicit Card. Explicit directions are
`vertical` (default), `horizontal` (one track per field, **no wrapping**) and `horizontal-labels`
(labels beside compatible controls, native vertical fallback at viewport ≤480px).
Use responsive Grid for reflow; each direct child stays a separate cell. Checkbox retains its
own native label arrangement. No corrective CSS or field-specific layout adapter is added.
Only the Form body is limited by `Form::maxWidth(?int $value)`: default 720px, a positive integer for a different limit, or null for no limit. Header, tabs and footer remain full width. Detail has no Form width limit.

Section and Card map directly to their native Astryx components, with optional label and description.
No surface is added around a Grid or FormLayout. Card is explicit and can wrap an entire Grid
without a heading. Native Section nesting inside Card retains Astryx's inset/border behavior;
choose the declared composition instead of corrective wrappers or CSS.

```php
Form::make()->maxWidth(1120)->schema([
    Card::make()->schema([
        Grid::make()->columns(['minWidth' => 320, 'max' => 2])->schema([
            Section::make('content')->label(__('Content'))->schema([$this->titleField()]),
            Section::make('publication')->label(__('Publication'))->schema([
                Date::make('published_on')->rules(['nullable']),
            ]),
        ]),
    ]),
]);
```

Explicit FormLayouts can be nested without wrappers between the declared groups:

```php
FormLayout::make()->schema([
    Text::make('title')->label(__('Title')),
    FormLayout::make()->direction('horizontal')->schema([
        Select::make('status')->options(['draft' => __('Draft'), 'published' => __('Published')]),
        Date::make('published_on'),
    ]),
    Checkbox::make('is_featured'),
]);
```

`description(string)` and `labelTooltip(string)` are separate optional Field metadata. Explicit
configuration overrides extension defaults, including an explicit empty string. Custom renderers
forward them to their compatible native controls; the value/change/error contract stays unchanged.
Text, Select and Date support both; Checkbox supports description only in the selected Astryx release.
A description is never converted into a tooltip by the selected layout.

Grid accepts a positive fixed column count or `['minWidth' => 220, 'max' => 3, 'repeat' => 'fit']`.
`max` and `repeat` are optional; omitted repeat uses native `fill`. Without max, minWidth may
exceed a narrow container, so use minWidth/max for examples intended to reach mobile.
After participation, Form defaults to `end` for only direct Field children and `stretch`
otherwise; `align('start' | 'center' | 'end' | 'stretch')` overrides either default.
Grid cells remain direct: no implicit FormLayout per field. Alignment applies to the entire
Field, including its status message, rather than the control baseline. Fixed columns and
horizontal FormLayout do not promise reflow. Nested horizontal-labels uses native behavior;
not every direction/control combination is guaranteed. GridSpan is not exposed.

## Values and persistence

`FormContext` contains the operation (`create`, `edit` or `action`); CRUD requires a model. Override `createForm()`
or `editForm()` to replace the common form completely. `onlyOnCreate()` / `onlyOnEdit()` remove
a field from presentation, validation and assignment for the other operation.

Fields add structural Laravel rules; `rules([...])` adds application rules. Flat attributes are
supported. Text edits strings, Select uses string-valued options, Date uses `YYYY-MM-DD` or null,
and Checkbox uses booleans. Text maps an initial null to an empty string. Laravel's normal
empty-string normalization applies on submission. Only participating validated fields are assigned,
through each field’s fill behavior; the controller saves once after complete validation. The host remains
responsible for ownership/defaults, policies, casts and model events.

CRUD validation uses normal Laravel/Inertia redirects and the `laraloopResource` error bag. The form retains invalid input, focuses the first
invalid control, and resynchronizes with server-confirmed values after success. Switching panel,
registration, operation or record creates a distinct form instance. Astryx owns native DateInput
draft behavior; there is no general client validator or blur coordinator.

### Record titles

Resource labels and record titles are independent. Set the model attribute explicitly:

```php
protected static ?string $titleAttribute = 'title';

public function singularLabel(): string
{
    return __('Post');
}
```

`recordTitle(Model $record): string` reads that attribute. An unconfigured attribute,
`null`, or an empty string falls back to `singularLabel().' #'.$record->getKey()`.
Numeric/string zero is a valid title. The fallback uses the primary key, not the route
key or slug. `singularLabel()` defaults to `label()` with no automatic inflection.
Override `recordTitle()` for a composed title; its model has already been authorized:

```php
public function recordTitle(\Illuminate\Database\Eloquent\Model $record): string
{
    return $record->code.' — '.$record->title;
}
```

CRUD Form JSON returns the translated operation in `title` and the loaded record title
in required `subtitle` (`null` for Create). The subtitle stays unchanged while editing
the draft. Full-page titles, Detail JSON and BelongsTo lookup labels keep their own contracts;
no invisible Form field or implicit title/name lookup is needed.

### Multiple choices and badge lists

`MultiSelect` and `CheckboxList` are ordinary Form Fields. Both accept an option map and
persist ordered, distinct string codes through Eloquent `array` casts:

```php
use Laraloop\Forms\Fields\{MultiSelect, CheckboxList};
use Laraloop\Tables\Columns\BadgeListColumn;
use Laraloop\Details\Entries\BadgeListEntry;

MultiSelect::make('channels')->options(['0' => 'Other', 'web' => 'Web', 'email' => 'Email'])
    ->description('Choose distribution channels.')->rules(['max:3']);
CheckboxList::make('audiences')->options(['readers' => 'Readers', 'members' => 'Members']);
BadgeListColumn::make('channels')->options(['0' => 'Other', 'web' => 'Web', 'email' => 'Email'])
    ->width(240)->overflow(maxVisibleItems: 2);
BadgeListEntry::make('audiences')->options(['readers' => 'Readers', 'members' => 'Members']);
// Model casts: ['channels' => 'array', 'audiences' => 'array']; nullable JSON columns.
```

Initial null is presented as `[]`; clearing persists `[]`. Missing input or a Field excluded
from the operation does not overwrite an attribute. Explicit `nullable` allows submitted
null; `required`, `min` and `max` keep their Laravel array semantics. Structural validation
rejects scalars, associative arrays, nested/non-string values, duplicates and unknown codes,
with errors on the Field itself. Invalid persisted data, including unknown option codes,
raises a configuration exception instead of silently discarding choices. The code `"0"` is valid.
MultiSelector and CheckboxList keep native Astryx behavior. Description works on both;
labelTooltip is supported by MultiSelector only.

BadgeListColumn and BadgeListEntry are independent of Form Fields. They prepare `{items: string[]}`
on the server, map optional labels, preserve order and equal labels, and fall back to unknown
codes as plain text. Null/empty lists display `—`; incompatible data fails explicitly.
Default rendering wraps all neutral, read-only badges. `overflow(true, minVisibleItems: 0,
maxVisibleItems: null, maxRows: 1)` opts into native OverflowList; `overflow(false)` restores
wrapping. Limits are nonnegative integers, rows at least one; the native minimum takes
precedence over a smaller maximum. `+N` opens a Popover containing only hidden items. It does
not change the row selection or run the row Action. Colors, item icons and scalar formatters
are not part of this API.

All data Columns support `width(?int)` and `minWidth(?int)` in positive pixels; null removes
that override. No override leaves Astryx's flexible default (native minimum 60px). Only
minWidth maps to proportional sizing; width maps to fixed pixel sizing. A final minWidth
larger than width is rejected at serialization, regardless of setter order. Index, Related
and TableWidget share this mapping. Technical Action columns keep their own sizing;
maxWidth, resize and persisted widths are not provided.

### Resource Forms in Dialog

Create and Edit open a page by default. Opt in on the Table action:

```php
Table::make()
    ->standaloneActions([CreateAction::make()->dialog()])
    ->rowActions([ViewAction::make(), EditAction::make()->dialog()]);
```

`dialog(false)` restores the page presentation. It is supported only for Create in
`Table::standaloneActions()` and Edit in `Table::rowActions()`, including HasMany tables.
View supports the read-only presentation described below. Detail/Form header actions, bulk
actions and arbitrary URL/command actions reject this option. Labels, icons, primary status and permissions keep their existing behavior.

Declare the Form once with `form()`, `createForm()` or `editForm()`. The Dialog reuses its
fields, layouts, tab error handling and custom renderers, with Save/Cancel and a header close button. Actions
configured on the Edit Form remain on the full page. Typeahead and Select keep native popovers;
there are no nested CRUD dialogs, dirty guards or inline BelongsTo creation.

The existing Create/Edit and store/update routes negotiate JSON for `Accept: application/json`
without `X-Inertia`. Direct links and Inertia page visits keep the original page/redirect flow.
JSON preparation is authorized; saving repeats the same authorization, query, validation,
Related parent/BelongsTo checks and `beforeSave`/`afterSave` cycle. The UI option does not grant
access or create an ActionRunner command.

Only a JSON `{ "saved": true }` response closes the Dialog, clears Table selection and reloads
the current Index or Related tab once through Inertia. URL, filters, sort and pagination stay
with that page; Create/Edit URLs do not carry return criteria. The existing page feedback
consumes server notifications, defaulting to Saved when the successful request has no toast.
A failed write leaves no success notification from that request. Reload failure never resends
an already successful write.

Validation keeps values and reveals the first invalid tab. Other errors use a public Banner;
a session error offers document navigation to sign in again. A save error can follow a completed
write (for example an `afterSave` exception), so there is no automatic retry. Cancel/Escape
close without saving; closing during submission is blocked and duplicate submissions are ignored.
The Dialog uses native Astryx sizing and scrolling, with an internal 800px desktop width.
Its native DialogHeader displays the operation and loaded record subtitle; tabs remain
in the Layout header, and footer commands align to the end. At opening, Astryx’s public
compact-touch rule selects a tall BottomSheet: a coarse pointer with width below 768px
or height below 500px. A narrow mouse
viewport still uses Dialog. Resizing keeps the chosen surface and the same Form draft/errors;
closing and reopening reevaluates the media condition. Submission prevents dismissal.
This adaptation does not apply to Action parameters, confirmations or read-only Detail.

All CRUD save paths (page, Related and JSON) share a translated Saved toast after
`afterSave()`, unless the host already supplied one. Validation retains field errors and
shows one Banner summary, using public general errors when available. There is no second
local success message.

### Resource Details in Dialog

View opens a full page by default. Opt in only on Table row actions, including HasMany:

```php
Table::make()->rowActions([
    ViewAction::make()->dialog()->icon('laraloop:view')->iconButton(),
    EditAction::make(),
]);
```

`dialog(false)` restores navigation. The existing show route returns `{ title, detail }`
for `Accept: application/json` without `X-Inertia`, using the same authorized record and
Detail schema as the page. Panel, Resource, record and Related membership checks still apply;
readable trashed records remain readable. The UI flag does not grant access.

The Dialog reuses Entry renderers, Section and Grid with native Astryx focus, sizing and scroll.
It shows Close and, after loading, Open full page. Closing leaves the mounted Table, URL,
criteria, selection and scroll intact, without a write, success callback or list reload.
Open full page visits the same show URL through Inertia. Detail actions and relationship tabs
appear only on that page; there is no nested Dialog, direct View-to-Edit transition or Drawer.

Form and Detail share only the JSON GET loader, cancellation and public loading/session errors.
Payload guards stay local to each domain, and the Form submit remains separate. Failed or
unexpected reads show a public Banner and Close; no technical exceptions or automatic retry.

### Resource panels and row activation

```php
Table::make()
    ->standaloneActions([CreateAction::make()->panel()])
    ->rowActions([ViewAction::make()->panel(), EditAction::make()->panel()])
    ->rowAction('view');
```

`panel()` and `dialog()` select one presentation; the last call wins, and either setter with
false returns to page navigation. The same group restrictions apply: standalone Create, row
View/Edit, including Related tables. `rowAction(string $name)` must reference a declared View
or Edit action; an invalid definition fails even for an empty list. Each row uses only its
server-presented, enabled action, with the same dispatch as its button. Click, Enter and Space
activate it; nested controls keep their own interactions.

The native resizable panel occupies only the table band on desktop, preserving the full-width
collection header/footer. On mobile it replaces the table and uses the AppShell breakpoint.
It reuses the Dialog JSON preparation and submission, not another CRUD endpoint; values, errors
and tabs survive a viewport change. Closing or replacing a dirty panel Form offers Continue
editing / Discard changes. Processing blocks close/replacement. This local check does not guard
page links, reload or browser exit, and does not change Dialog dismissal. No panel URL parameter
or size persistence is added. Page/Dialog configurations remain available.

### Resource save hooks

Override either hook on the Resource when a rule belongs specifically to its admin Create/Edit
flow. No declaration is required on Form or ResourceConfiguration:

```php
use Illuminate\Support\Facades\Log;
use Laraloop\Forms\FormContext;

public function beforeSave(FormContext $context): void
{
    if ($context->operation === 'create') {
        $user = $context->request?->user() ?? throw new \LogicException('Comment creation requires an authenticated request.');
        $context->record?->setAttribute('user_id', $user->getAuthIdentifier());
    }
}

public function afterSave(FormContext $context): void
{
    Log::info('Comment saved from Laraloop', [
        'comment_id' => $context->record?->getKey(),
        'operation' => $context->operation,
    ]);
}
```

The controller authorizes the request, validates the Form and fills its participating Fields,
then calls `beforeSave()`, persists with Eloquent, calls `afterSave()` only on success, and
returns the existing response. Both hooks receive the same `FormContext` and model used by the
Form. CRUD supplies `operation` (`create`/`edit`), `record`, `request`, `panel` and `resource`;
`relation` is present only for Related. The context type also serves other uses with nullable
members, but these hooks run only in CRUD. The record has its identifier in `afterSave()`.

Set server-owned attributes directly in `beforeSave()`, without exposing a Field. Host code
is responsible for those values: they are not automatically revalidated. Do not call `save()`
from the hook to complete the ordinary Form write. Related still saves through the native
Eloquent relationship, which imposes the parent; existing BelongsTo and access checks remain.

Invalid input or denied access runs neither hook. A `ValidationException` from validation,
fill or `beforeSave()` uses the existing `laraloopResource` error bag. Other exceptions propagate.
Eloquent returning `false` (for example, an event cancelling persistence) raises a
`RuntimeException` before followup or success. A successful unchanged Edit still runs both hooks.

`afterSave()` is **not afterCommit**. It runs after Eloquent returns, potentially inside an
external transaction; its failure propagates without an automatic rollback or retry. It does
not refresh the model or save any further changes. Each hook runs once at its step in a request,
not once across repeated requests. Reads, custom Action callbacks and model writes outside
Resource CRUD do not invoke them. Use Eloquent events for rules that apply everywhere: the
Playground keeps Comment's UUID default on the model and assigns its authenticated owner only
in the Resource. External writers and seeders supply their own owner explicitly.

## BelongsTo fields

Resource Create/Edit forms can select a single related record using native Astryx Typeahead:

```php
use Laraloop\Forms\Fields\BelongsTo;

BelongsTo::make('post') // Comment::post(), not the foreign-key column
    ->label(__('Post'))
    ->resource(PostResource::class)
    ->titleAttribute('title')
    ->descriptionAttribute('status')
    ->placeholder(__('Search posts…'))
    ->hasEntriesOnFocus()
    ->query(fn ($query) => $query->where('status', 'published'))
    ->rules(['required']);
```

Declare the Eloquent BelongsTo relationship on the source model and register the target Resource
in the current Panel. Use `resource(PostResource::class, registration: 'editorial')` when the
class has multiple registrations. Missing/ambiguous registrations, mismatched models and
unsupported relations (including MorphTo) are configuration errors. `titleAttribute()` names
a textual column; `descriptionAttribute()` optionally resolves text or null for result items.
`description()` and `labelTooltip()` remain the field's own metadata.

Optional settings are `minQueryLength(1)`, `debounceMs(150)`, `optionsLimit(10)` and
`hasEntriesOnFocus(false)` with these defaults. Limits and minimum query length must be positive;
debounce may be zero. Empty-query bootstrap is enabled only by `hasEntriesOnFocus()`. The server
limits results and checks the minimum length independently of browser input. Native Typeahead
owns debounce, loading, clearing, keyboard interactions and lookup failures; there is no custom
network feedback or retry. Free text does not assign a record.

The native relation builder preserves explicit Eloquent conditions, eager loading and scope
removals. The target registration's common query runs before the local field query; Index
criteria are not inherited. Callback return values are ignored. Group `orWhere` clauses with
`where(function (...) { ... })` to preserve other conditions. Results are ordered by configured
orders, then title and owner key. Only the title is searched.

The Form stores the relation's owner key as a string or null, independently of route keys and
foreign-key names. Lookup and new assignments require target policy/list access and the same
candidate scope; neither target `update` nor per-record `view` filters options. Source Create/Edit
access is checked separately. Laravel validates every submitted new choice, including forged IDs.
A new assignment also checks `add{SourceModel}` on the selected parent's policy (for example,
`PostPolicy::addComment(User $user, Post $post)`). This applies both in Create and when changing
the persisted parent in ordinary Edit, without requiring an inverse HasMany declaration.
A missing parent policy denies access; a missing addition method allows it only when Gate
returns no decision. Explicit denials and Gate hooks remain authoritative. The public policy
message, or translated `Not allowed`, becomes a field error before fill/save. This permission
does not filter the Typeahead menu. An unchanged persisted key and nullable dissociation do
not request a new addition. Use `rules(['nullable'])` only if the host schema permits clearing
the foreign key.

In Edit, the persisted choice remains visible even when excluded by the local candidate filter.
If common scope or target access prevents reading it, a translated generic label replaces its
content. Submitting that same persisted key preserves the association; application validation
still applies. This exception never applies to Create defaults or client-supplied initial values.
Eloquent associates/dissociates the source model; the ordinary controller saves it once, without
saving the target. An omitted optional field leaves its existing value unchanged.

The backend generates a context-specific `optionsUrl` and `selectedOption` in field props.
`GET /{panel}/{resource}/_fields/{field}/options` accepts `operation`, the source `record` route key
for Edit, and optional string `q` (up to 500 characters), returning `{items: [...]}`. Unknown,
excluded or non-searchable fields return 404. Caller-supplied limits or target configuration do
not expand the PHP definition. `BelongsToOption` and `BelongsToProps` are exported TypeScript types.

`FormContext` also carries optional `request`, `panel` and `resource` for Resource CRUD.
Field extensions may accept `?FormContext $context = null` in `props()`, `structuralRules()`,
`validationRules()` and `toData()`; update overridden signatures accordingly. `getLabel()` reads
the label without serialization, and `Form::fields($context)` returns participating leaves without
preparing presentation props. A searchable extension implements the small `ProvidesOptions`
interface. No new Field type checks are required in Form. BelongsTo requires the Resource context;
Action parameters, inline creation and other relationship types are outside this release.

## Frontend and separate host pages

The host entry imports `createLaraloopApp` and `@laraloop/core/style.css`; see the
[frontend contract](frontend/README.md). It must be included in the host Vite inputs.
The default is `resources/js/laraloop.tsx`. Publish `laraloop-config` with Laravel's
`vendor:publish` command to change `laraloop.vite_entry`, and change the Vite input too.
The package root view remains in the package.

Keep the host's own Inertia middleware on its own routes, rather than the global `web` group.
Cross between the separate frontends with a full document navigation. Route caching is supported;
register panels deterministically for both Artisan and HTTP.

The [local extension](../../apps/playground/app/Laraloop/Fields/ParagraphTitle.php) subclasses
`Text`, emits `playground:paragraph-title`, and uses a host Astryx TextArea renderer registered
through the public API. The core Form needs no changes.

## Package checks

From the repository root:

```sh
composer --working-dir=packages/laraloop test
composer --working-dir=packages/laraloop quality
```

See the [delivery report](../../specs/001-foundation/review.md) for the tested environment and limits.

## Table search, sorting and filters

Configure the generic Index entirely in PHP:

```php
use Laraloop\Tables\Columns\{TextColumn, DateColumn};
use Laraloop\Tables\Filters\{SelectFilter, BooleanFilter, DateRangeFilter, Operator};
use Laraloop\Tables\Table;

public function table(): Table
{
    return Table::make()
        ->columns([
            TextColumn::make('title')->label(__('Title'))->sortable(),
            DateColumn::make('published_on')->label(__('Published on'))->sortable(),
        ])
        ->searchable(['title'])
        ->defaultSort('title', 'asc')
        ->filters([
            SelectFilter::make('status')->label(__('Status'))
                ->options(['draft' => __('Draft'), 'published' => __('Published')])
                ->operators([Operator::IS, Operator::IS_NOT, Operator::IS_ONE_OF, Operator::IS_NOT_ONE_OF]),
            BooleanFilter::make('is_featured')->label(__('Featured')),
            DateRangeFilter::make('published_on')->label(__('Published on'))
                ->operators([Operator::BETWEEN, Operator::NOT_BETWEEN, Operator::IS_NULL]),
        ]);
}
```

`searchable()` searches the whole phrase across declared attributes using a grouped OR.
Multiple conditions, including repeated filters, combine with AND. `%` and `_` in search text
are literal characters. Matching case and collation follow the database. Filter keys must be
unique and cannot use the reserved search key `__search`.

`Operator` provides string constants for core operators; custom filters can still accept their own
operator strings. This catalog does not validate or execute application queries.

`operators()` is optional: Select and Boolean expose only `is` by default; DateRange exposes
only `between`. An explicit list exposes exactly those operators and starts with its first one.
Select supports `is`, `is_not`, `is_one_of`, `is_not_one_of`; Boolean supports `is`; DateRange
supports `between`, `not_between`. All three also support explicitly enabled `is_null` and
`is_not_null`. Negations follow SQL NULL semantics and do not include NULL records.
Missing values, empty lists, undeclared options and reversed ranges are errors. `"0"` is a valid
Select choice and Boolean `"0"` becomes false. DATE endpoints are inclusive UTC calendar days;
relative dates and application timestamps are outside this contract.

### Text and number filters

```php
use Laraloop\Tables\Filters\{TextFilter, NumberFilter, Operator};

TextFilter::make('title')->label(__('Title'))
    ->operators([Operator::CONTAINS, Operator::NOT_CONTAINS, Operator::IS,
        Operator::IS_NOT, Operator::STARTS_WITH, Operator::ENDS_WITH,
        Operator::IS_NULL, Operator::IS_NOT_NULL]);
NumberFilter::make('quantity')->label(__('Quantity'))->integer()->min(0)
    ->operators([Operator::IS, Operator::GREATER_THAN_OR_EQUAL,
        Operator::LESS_THAN_OR_EQUAL, Operator::IS_NULL]);
NumberFilter::make('rating')->label(__('Rating'))->min(0)->max(5)->units(__('points'));
```

Without `operators()`, TextFilter exposes **CONTAINS only** and NumberFilter **IS only**.
The first explicitly configured operator is the initial one. TextFilter supports the eight
operators in the example. NumberFilter supports IS, IS_NOT, GREATER_THAN,
GREATER_THAN_OR_EQUAL, LESS_THAN, LESS_THAN_OR_EQUAL, IS_NULL and IS_NOT_NULL.
They work in Index and Related PowerSearch; Quick and column-header controls are not supported.
There is no frontend registration: Astryx owns the native text/integer/float editors.

TextFilter targets one qualified attribute and can coexist with `Table::searchable()`.
Text must satisfy Laravel's `required`/`string` rules; the comparison value is not trimmed.
Partial matches escape `%`, `_` and `!` as literal characters and bind the value; case matching
follows the database collation. IS/IS_NOT use ordinary equality/inequality. Negative comparisons
exclude SQL NULL; explicitly enable IS_NULL/IS_NOT_NULL to match null, without an operand.

NumberFilter accepts finite JSON numbers in `[-9007199254740991, 9007199254740991]`.
Numeric strings and booleans are rejected. `integer()` requires an integral value without
rounding; `integer(false)` restores decimal input. `min()` and `max()` are inclusive limits
on the **operand**, not implicit constraints on the dataset. Non-finite or inverted limits,
and integer ranges containing no integer, are configuration errors at serialization/validation,
independent of setter order. Passing null removes a limit or `units()`. Units only label the
control; they do not convert values or change SQL. There is no step or numeric BETWEEN API.
Use two enabled comparisons on the same attribute for an interval; conditions combine with AND.
This is ordinary numeric filtering, not arbitrary-precision decimal arithmetic.

PowerSearch receives `minValue`, `maxValue` and `units` only when configured. The server
validates the numeric domain and constraints independently. A finite number outside a constraint
keeps its editable token and server error without querying records; malformed native values
use the existing Reset criteria flow. The native NumberInput commits its draft on blur or Enter.

`defaultSort(attribute, direction)` accepts a trusted PHP attribute, including a hidden one.
Quick filters are opt-in on existing definitions with `->quickFilter()`. Their fixed operator
is the final `defaultOperator`, normally the first configured operator. Native `enum`, `enum_list` and custom values with a non-empty `renderer` string and a `props`
array are supported; unsupported opt-ins fail during final serialization, independent of setter order. Boolean and Trashed use their existing native enum values.

```php
SelectFilter::make('status')->options(['draft' => __('Draft'), 'published' => __('Published')])
    ->operators([Operator::IS_ONE_OF, Operator::IS_NOT_ONE_OF])->quickFilter();
BooleanFilter::make('is_featured')->quickFilter();
```

Selector/MultiSelector and PowerSearch represent the same applied conditions. The quick control
is active only for one representable condition with the fixed operator; duplicates and other
operators remain advanced and contribute to its indicator. Changing/clearing a quick control
replaces/removes all conditions for that field, leaving the others intact. Simple search commits
on Enter or clear, never per keystroke. OverflowList holds controls that do not fit. Existing URL
criteria, server validation, sorting, pagination and selection rules are unchanged.

Only `sortable()` columns accept browser sort parameters. The final order replaces previous
query orders and appends the primary key ascending as a tie breaker, unless it is already the
primary order. Without a default, ordering uses the primary key ascending. Pagination runs in SQL
after validation and all criteria.

`Table::pagination(default: 25, options: [10, 25, 50, 100])` configures the default and available
page sizes; omitting it uses these values. Options must be a non-empty list of distinct positive
integers, containing the positive default. Their order is preserved. Invalid definitions throw
`InvalidArgumentException`. The optional URL parameter `per_page` must be one of those values;
invalid input produces criteria feedback without reading the list. The footer shows a native
page-size menu above its trigger, numeric pages on desktop and range/total below 768px. The
selector remains available for empty results and single-page lists. Changing size starts at page 1
and preserves criteria and selection. The explicit choice survives other visits, history and
ordinary Action returns; Reset criteria removes it. It is never stored in localStorage and never
limits the complete set processed by a bulk Action.

`applyUsing(Closure)` replaces a filter's SQL behavior while retaining its description and
Laravel validation. It receives the scoped Eloquent builder, normalized value and operator.
For example, `BooleanFilter::make('has_comments')->applyUsing(fn ($query, bool $value) =>
$value ? $query->whereHas('comments') : $query->whereDoesntHave('comments'))` does not require a
`has_comments` column. Callbacks add clauses to the supplied builder; do not replace it, execute
it or paginate. Laraloop nests their clauses so an OR does not escape preceding scope constraints.

PowerSearch owns drafts, popovers, Apply/Cancel and tokens. Confirmed changes use Inertia GETs:
`filters` is the JSON native condition list, `sort=title` / `sort=-title` selects direction, and
`page` selects a positive page. Filter/sort changes return to page 1; pagination keeps criteria.
Back/Forward restores Inertia props; reload requests the current URL again. Invalid criteria
return an HTTP 200 Index with native errors and no list query/count. Editable conditions stay
available; structurally unreadable input offers an explicit reset. List filters never govern
Detail/Edit access: common scope and policies still do.

Action preparation and execution reject invalid targets/origins. Index error `source`
distinguishes `filters` (including search), `sort`, `page` and `per_page`; only filter errors mark
PowerSearch. Unknown query parameters, including legacy `selection`, do not change the dataset.
Native EmptyState presents Reset criteria for invalid input or Clear filters for an editable
empty search. A list without filters has distinct empty text and no filter-removal prompt.
Empty tables render EmptyState within the available content width, retaining the page-size selector.

For a custom renderer, subclass a Filter and override protected `valueDefinition(string $operator)`
to return `['type' => 'custom', 'renderer' => 'app:my-filter', 'props' => [...]]` for selected operators.
The host registers `powerSearch: { component, getString }` and/or `quick: Component` through
`configure({ registerFilter })`; at least one capability is required. Missing requested capabilities
and duplicate registrations produce explicit errors. A PowerSearch-only extension remains valid
without `quickFilter()`.
`FilterRendererProps<TValue = string, TProps = Record<string, unknown>>` exposes nullable `value`,
`onChange`, optional `isDisabled`, `placeholder` and PHP configuration in `props`.
`FilterRegistration<TValue, TProps>` types both capabilities. Custom values remain opaque JSON
strings on the client; the backend decodes them before inherited validation and normalization.
`getString(value, props)` supplies the PowerSearch token summary; its native Editor bridge retains
Apply/Cancel. Quick applies immediately, and `onChange(null)` removes only that field's conditions.
The bootstrap registers core `enum`/`enum_list` Quick controls; native PowerSearch controls remain
with Astryx. Boolean and Trashed reuse `enum`. Filter renderers do not use Form Field contracts.

See the [segmented PHP filter](../../apps/playground/app/Laraloop/Filters/SegmentedSelectFilter.php),
[shared React control](../../apps/playground/resources/js/extensions/SegmentedSelectFilter.tsx) and
[Quick wrapper](../../apps/playground/resources/js/extensions/SegmentedSelectQuickFilter.tsx).
The wrapper adds a native clear button using `clearLabel` translated by PHP. PowerSearch keeps
its own Cancel and token removal: Astryx 0.7.5 does not forward null from its custom Editor.
No renderer is loaded from a browser-supplied module name; registrations belong to each app runtime.
Inline/popover column-header filters are not implemented.

## Resource actions

Declare actions in the surface that presents them. Every group defaults to empty, and each
setter replaces its group:

| Declaration                       | Target                | Primary allowed |
| --------------------------------- | --------------------- | --------------- |
| `Table::standaloneActions([...])` | No record             | Yes             |
| `Table::rowActions([...])`        | Row record            | No              |
| `Table::bulkActions([...])`       | Selected Collection   | No              |
| `Detail::actions([...])`          | Displayed record      | Yes             |
| `Form::actions([...])`            | Persisted Edit record | Yes             |

```php
use App\Models\Post;
use Laraloop\Actions\{Action, CreateAction, ViewAction, EditAction};
use Laraloop\Details\Detail;
use Laraloop\Forms\Fields\Date;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Tables\Table;

// A normal host factory can share behavior without sharing mutable declarations.
function publishPost(): Action
{
    return Action::make('publish')->label(__('Publish'))->authorize('publish')
        ->disabledWhenUnauthorized()
        ->form(Form::make()->schema([Date::make('published_on')->rules(['required'])]))
        ->fillForm(fn (Post $record): array => ['published_on' => $record->published_on])
        ->action(function (Post $record, array $data): void {
            $record->update(['status' => 'published', 'published_on' => $data['published_on']]);
        });
}

// In table():
Table::make()->standaloneActions([CreateAction::make()])
    ->rowActions([ViewAction::make(), EditAction::make(), publishPost()]);

// In detail():
Detail::make()->actions([EditAction::make(), publishPost()->primary()]);

// In form(FormContext $context), or configure actions directly in editForm():
Form::make()->actions($context->operation === 'edit' ? [ViewAction::make(), publishPost()->primary()] : []);
```

Names contain ASCII letters, digits, underscore or hyphen and are unique **within a group**.
The same name can identify different commands in different groups. Normalization clones declarations
and derives the target; changing one normalized group does not mutate a reused Action instance.
Invalid combinations throw `InvalidArgumentException` with the action name, group and reason.
No surface derives commands from another. There is no Resource/HasMany action catalog or page/target
selector on individual actions.

Callbacks receive `(Model $record, array $data)`, `(Collection $records, array $data)` or `(array $data)`
for record, bulk and standalone groups respectively. They return nothing or a Laravel RedirectResponse.
Form/fillForm factories receive the record, Collection or no arguments. There is no implicit injection.

Record actions accept `label(string|Closure)`, `icon(string|Closure)` and
`authorize(string|Closure)`. Each callback receives the persisted model and must return a
string. `authorize()` selects an ability for Gate; it never returns a permission boolean.
An explicit ability, including a callback returning `runAction`, does not use the default
update/delete fallback. Bulk and standalone properties stay static. Preset abilities remain fixed.

```php
Action::make('publication')
    ->label(fn (Post $record): string => $record->status === 'draft' ? __('Publish') : __('Unpublish'))
    ->authorize(fn (Post $record): string => $record->status === 'draft' ? 'publish' : 'unpublish')
    ->requiresConfirmation()
    ->form(fn (Post $record): ?Form => $record->status === 'draft'
        ? Form::make()->schema([Date::make('published_on')->rules(['required'])])
        : null)
    ->action(function (Post $record, array $data): void {
        $publishing = $record->status === 'draft';
        $record->update(['status' => $publishing ? 'published' : 'draft',
            'published_on' => $publishing ? $data['published_on'] : null]);
    });
```

`applicableWhen(fn (Post $record): bool => ...)` adds a condition to record/bulk commands.
It combines with native active/deleted state guards and runs before authorization. A false
result hides a record command even with `disabledWhenUnauthorized()`; direct requests are
also rejected. Bulk filters out inapplicable records before Gate. Links and standalone actions
reject this predicate. Property/Form callbacks must be read-only; their results never mutate
the shared definition. Empty abilities, wrong result types and icon-only actions without a
resolved icon are configuration errors. Dialog title/confirm defaults follow the resolved
label; their explicit overrides and success text remain static.

`primary()` marks one explicit header action. `Action` defaults to false and `CreateAction` to true;
use `CreateAction::make()->primary(false)` before choosing an alternative. At most one declaration
per header group may be primary, checked before authorization. A hidden primary never promotes a
secondary. Row and bulk groups reject primary declarations. Detail/Edit render the primary outside
overflow; destructive tone takes precedence, and disabled state remains authoritative.

Additional Form actions require the Edit context, including direct validation calls. Create and
Action parameter Forms reject nonempty action groups. Edit resolves and authorizes the persisted
record before building its Form, with the real FormContext; unsaved CRUD values do not configure or
execute these commands. Schema, Save/Cancel and Action parameters stay separate.

`url(string|Closure)` creates a document link; Create/View/Edit use Inertia and the current
registration's URLs. Create belongs only in standalone groups, View/Edit only in record groups.
Links cannot be bulk commands, have a Form or require confirmation. `destructive()` implies
confirmation; `requiresConfirmation()` adds it separately. Parameters and confirmation share a
native Dialog. `dialogTitle()`, `dialogDescription()`, `confirmLabel()` and `cancelLabel()` customize
text. Custom callbacks own their effects and redirects; model-operation presets are described below.

The existing `origin.page` and `target.kind` select the server group before name lookup: Index
accepts standalone/record/bulk, Detail and Edit accept record only. Invalid pairs return 422 JSON
on preparation and 400 on submission; missing groups/names and links invoked as commands return 404. No additional surface identifier is sent. Both requests repeat authorization.

`authorize()` uses the declared model policy ability. Standalone commands require an explicit
ability. Otherwise record/bulk actions use `runAction`, or `runDestructiveAction` when destructive;
only a missing method without a Gate decision falls back to `update` or `delete`. A denied record
action is hidden unless `disabledWhenUnauthorized()` is enabled; a custom denial message is
shown accessibly. Special denial statuses, including 404, remain hidden and are preserved by the
endpoint. UI visibility is never authorization: GET preparation and POST execution check again.

The presenter resolves one Form definition per visible record command, without serializing
fields or initializing values. Bulk/standalone Forms remain deferred. A record factory may
return null: confirmation is used when requested, otherwise the existing direct command.
`fillForm()` runs only when a Form exists.

`GET {base}/_actions/{action}/form` returns `{ key, form, dialog, excludedCount }`, without effects.
A declared factory can now return null; a command without any Form declaration still rejects
this GET. A present Form always includes dialog metadata. If a stale Form link prepares null,
the client uses the current confirmation or submits directly once; closing or replacing the
interaction prevents late submissions. No preliminary GET is added to ordinary direct commands.
`POST {base}/_actions/{action}` rechecks applicability, the current ability and Form, validates
parameters and invokes the callback once. Without a current Form the callback receives `[]`,
ignoring supplied data. State changes that introduce required parameters fail normal validation;
there is no automatic second submission, record version lock or retry.
`fillForm()` is explicit and defaults to an empty array: an attribute with the same name is never
read or saved implicitly. `Form::toData($context, $values)` prepares supplied values even for `[]`.
Field extensions can override `prepareValue(mixed $value): mixed` for both explicit parameters
and CRUD; existing `resolve(Model)` overrides still work in CRUD. `onlyOnCreate()`/`onlyOnEdit()`
do not participate in actions. Only validated fields reach the callback; `_action` is reserved.
The `laraloopAction` error bag preserves parameters after errors and leaves unsaved Edit values intact.

Bulk selection belongs to the current search. Explicit route keys survive ordinary page,
sort and page-size visits; changed filters, invalid criteria or Resource/Panel changes clear
them. Native history remounts also clear local selection. **Select all** selects the current
matching dataset minus exclusions; it discards prior explicit keys. No matching ID list is
downloaded. Search and its toggle are hidden during selection, then return to their prior
open/closed state after the **Clear selection** X button. Desktop actions wrap when needed;
mobile defaults to the Bulk actions menu, subject to Action placement. Global selection hides Select all and shows the exclusion count.
There is no selected-only view, selection menu or selection parameter in Index URLs/origins.

Both explicit and global bulk commands start from the originating list query and current validated filters.
Every applicable record is authorized before the single callback: the default blocks all on any denial;
`skipUnauthorizedRecords()` removes policy-denied records and reports their count. Explicit
keys missing from this dataset stop execution with 404 before applicability, even with skip enabled.
Inapplicable records and manual exclusions do not contribute to `excludedCount`. No applicable
records produce “No records to process.”; no authorized records after skip produce “No authorized
records to process.” Neither invokes the callback or produces success. Empty selections
never mean all. The collection is resolved again at POST; there is no built-in cap, chunking,
transaction, queue or retry. Callbacks own those policies.

A deselection clears global mode when all results are loaded on the current page and every
loaded key is excluded. With partial pages, the global descriptor remains active; the X clears
it explicitly. The summary describes exclusions without promising an authorized record count.
Errors retain selection when the search is unchanged. Default success clears it and returns to
the validated list origin with its filters, sort, page and size; an explicit callback redirect
wins. The return descriptor never supplies the action's targets.

`Laraloop\Notifications\Notification::make($message)->success()->toast()` uses native Inertia
flash. `warning()`, `error()` and `banner()` are also available; default tone is info. One entry
per destination is kept. Success appears only after the callback returns; a callback toast takes
precedence over the generic success. Excluded records use a warning Banner, without claiming a
modified-record count. Feedback is not replayed by Back/Forward.

The [Playground catalog](../../apps/playground/app/Laraloop/Resources/Posts/PostResource.php) demonstrates record,
standalone, destructive and bulk actions. See the [003 report](../../specs/003-resource-actions/review.md)
for qualification and remaining limits.

## Database notifications

Enable the capability on a registered Panel:

```php
class AdminPanel extends Panel
{
    protected static bool $databaseNotifications = true;
    // Existing key, path, resources and authentication configuration.
}
```

The authenticated user must be a persisted Eloquent model using Laravel's `Notifiable`
trait. The host owns the standard `notifications` table: if absent, run
`php artisan make:notifications-table`, review the migration for the recipient key type
(`morphs`, `uuidMorphs` or `ulidMorphs`), and migrate the intended database. Laraloop does
not migrate the host automatically or probe its schema on each request. The enabled
Panel reserves the `notifications` resource path.

```php
use Laraloop\Notifications\Notification;

Notification::make('Your post is published')
    ->success()
    ->description('Open the post to review it.')
    ->icon('laraloop:view')
    ->url('/admin/posts/42')
    ->database($recipient, AdminPanel::class);
```

The recipient and Panel class are explicit, so delivery also works outside an HTTP
request. Delivery is synchronous through Laravel's database channel, without flash or
a required queue. The default tone is `info`; `success()`, `warning()` and `error()` select
other tones. `description()`, `icon()` and `url()` accept null. Links accept HTTP(S) URLs
or absolute local paths, rejecting protocol-relative URLs and executable schemes.
Toast/Banner keep their existing message/tone presentation.

A normal Laravel notification can reuse the payload:

```php
public function via(object $notifiable): array
{
    return ['database'];
}

public function toDatabase(object $notifiable): array
{
    return \Laraloop\Notifications\Notification::make(__('posts.published'))
        ->success()
        ->toDatabase(AdminPanel::class);
}

// Laravel resolves the message while delivering the notification in this locale:
$recipient->notify((new PostPublished)->locale('it'));
```

Text is stored after translation and is not translated again when the reader changes
language. All operations start from the signed-in user's native notifications relation,
filtered by Laraloop format and the stable Panel key. Arbitrary host notifications and
notifications for other users or Panels remain outside the Drawer. A link grants no
additional authorization at its destination.

The shell exposes a Bell, an unread indicator and a native Drawer. All/Unread and cursor
pagination (20 items per portion) run on the server. Read/unread, dismiss and mark-all-read
persist immediately; successful commands reload the current filter's first portion.
Opening the Drawer does not mark notifications read. Following a link confirms marking
it read, then performs document navigation. An informative row has no navigation action.

Only the count polls, approximately 30 seconds after the last operation completes, while
the document is visible. List reads and commands suspend count reads. Failures retain the
last valid count; unknown does not mean zero. Authorization/session failures stop polling;
reopening reads the list explicitly. Writes are not retried, and closing the Drawer does
not cancel an already dispatched write. No page visit, Widget refresh, shared cache or
cross-tab synchronization is introduced.

TopNav presents theme, optional notifications, then Account/logout. The Account menu
links through Inertia; logout uses the native POST/CSRF form. A Panel with logout only
gets a direct icon button; a Panel with neither capability gets no placeholder.

## Delete, Restore and ForceDelete

Use the same presets in independently declared groups; names may be reused across groups:

```php
use Laraloop\Actions\{DeleteAction, RestoreAction, ForceDeleteAction};
use Laraloop\Tables\Filters\TrashedFilter;

// In table():
Table::make()->columns([TextColumn::make('title')])->filters([TrashedFilter::make()])
    ->rowActions([DeleteAction::make(), RestoreAction::make(), ForceDeleteAction::make()])
    ->bulkActions([DeleteAction::make(), RestoreAction::make(), ForceDeleteAction::make()->skipUnauthorizedRecords()]);

// In detail():
Detail::make()->actions([DeleteAction::make(), RestoreAction::make(), ForceDeleteAction::make()]);

// In editForm():
Form::make()->actions([DeleteAction::make()]);
```

Delete works on active models and calls `delete()`: ordinary models are physically removed,
while models using Laravel `SoftDeletes` are soft deleted. Restore and ForceDelete require
that trait and only apply to trashed records; they call `restore()` and `forceDelete()`.
The filter also requires SoftDeletes. All three presets require confirmation and their own
policy abilities (`delete`, `restore`, `forceDelete`), without fallback or bulk-specific abilities.
A missing policy or operation method denies access. Label, icon, confirmation text and success
message remain customizable; replacing the ability/command, adding a parameter Form or declaring them in a
standalone group is invalid. Presets appear only in their explicitly configured groups.

`TrashedFilter::make('trashed')->label(__('Deletion status'))` uses the native PowerSearch enum
with `active`, `trashed`, `all` and only `is`. Without a token the host's normal query remains
unchanged. With a token only SoftDeletingScope is removed; ownership, other global scopes,
search and explicit conditions are preserved. Repeated tokens compose with AND. The filter
cannot replace its query callback or provide arbitrary options. Custom soft-delete columns
and route keys are supported.

The ordinary Detail may show authorized trashed records. Edit/Update and custom commands remain
active-only; Related tabs are hidden while the parent is trashed. Related child View uses the
same authorized trashed resolution, while lookup and Related Edit/Update remain active-only. Delete/ForceDelete from a record page return to the canonical
Index; Restore from Detail remains on that record. Commands from Index retain validated criteria.

Bulk commands resolve the current dataset and every explicit selected ID before discarding
non-applicable states. Permissions are checked on all remaining records before any execution;
`skipUnauthorizedRecords()` counts only policy denials, not ignored states. No applicable or
authorized records means no execution or success. Each model's events run, including vetoes:
`false` yields an Action error, while exceptions keep the existing error path. Execution is
synchronous, without an automatic transaction, rollback, cascade, retry or chunked callback.

## Localization

The Panel selects the request language. Override `locale(): string` on your Panel to return
`'it'` or `'en'`; the default is `config('app.locale')`. Laraloop uses Laravel for server
messages and Astryx's native translator for interface messages. The document and the native
controls receive the same locale. Underscores are normalized to hyphens for HTML/Astryx
(`it_IT` becomes `it-IT`), while Laravel catalog lookup keeps the original locale.

Resource labels, option labels, policy messages and validation remain application-owned:
write `->label(__('posts.title'))` when you want translation. Literal labels and record values
are displayed unchanged. Supply Laravel validation catalogs for the rules your application uses.
The core includes English and Italian; the native Italian Astryx catalog is loaded by the
frontend. Regional PHP catalogs and additional languages remain the host's responsibility.

Customize only the entries you need with Laravel's package overrides:

```php
// lang/vendor/laraloop/it/messages.php — resolved by Laravel on the server
return ['not_allowed' => 'Non hai il permesso di eseguire questa operazione.'];

// lang/vendor/laraloop/it/ui.php — flat keys, interpreted by Astryx
return [
    '@laraloop.save' => 'Salva modifiche',
    '@astryx.pagination.next' => 'Pagina successiva',
];
```

The complete source catalogs are `resources/lang/{en,it}/{messages,ui}.php` in the PHP
package. Server messages use Laravel syntax, including `trans_choice` for server counts.
UI messages use ICU, not Laravel's `:parameter` syntax. Do not copy Astryx's native catalogs
into PHP: sparse `@astryx.*` overrides are enough.

For an extension, add a key to the UI override or use an explicit additional Laravel group:

```php
// config/laraloop.php
return ['ui_catalogs' => ['editor']];

// lang/it/editor.php
return [
    '@app.editor.word_count' => '{count, plural, one {# parola} other {# parole}}',
];
```

A registered package group such as `acme-editor::ui` works in the same list, including normal
Laravel overrides under `lang/vendor/acme-editor/{locale}/ui.php`. Groups must be flat maps
of nonempty string keys to strings; dots in keys are literal. Only explicitly listed groups
and the core UI catalog are sent to the browser. Invalid configuration raises a developer
configuration error; Laraloop does not parse ICU on the server.

```tsx
import { useTranslator } from '@astryxdesign/core/i18n';

function WordCount({ count }: { count: number }) {
  const t = useTranslator();
  return <span>{t('@app.editor.word_count', { count })}</span>;
}
```

There is no second registration of these strings in `createLaraloopApp`. The shared Astryx
provider covers the shell, pages, portals and record panels. Pure helpers can receive the
native translator or an already resolved string. Counts update locally without translation
requests. `localization: { locale, messages }` replaces the former page `ui` prop; autonomous
Form/Detail/Action JSON does not duplicate the catalog.

Precedence is explicit:

1. Laravel applies host overrides inside each group and language.
2. The core group is loaded first, then `ui_catalogs` in order; the last group wins within
   the same language.
3. Laraloop/extension keys fall back individually from the current language to
   `app.fallback_locale`, then English. Available current-language text beats fallback text
   from a later group. Missing keys retain Astryx's native diagnostic behavior.
4. `@astryx.*` overrides are included only for the current language. Native catalogs and their
   own fallback handle the remaining Astryx keys; English host overrides cannot replace native
   Italian text.

See the Playground's `/localization/posts` alongside `/admin/posts` for a working example.

## Dashboard and widgets

A Panel can implement `dashboard(): ?Laraloop\Dashboards\Dashboard`; the default is `null`.
The optional page is available at `/{panel}/dashboard` and appears first in navigation.
`dashboard` is reserved as a Resource slug only for Panels that enable it. The Panel's
`homeUrl()` remains unchanged unless the host overrides it explicitly.

```php
use App\Models\Post;
use Laraloop\Dashboards\Dashboard;
use Laraloop\Layouts\Grid;
use Laraloop\Widgets\{Counter, CounterResult, Goal, WidgetContext};

public function dashboard(): ?Dashboard
{
    $mine = fn (WidgetContext $context) => Post::query()
        ->where('user_id', $context->request->user()->getAuthIdentifier());

    return Dashboard::make()->schema([
        Grid::make()->columns(['minWidth' => 280, 'max' => 3])->schema([
            Counter::make('my-posts')->label(__('My posts'))
                ->count($mine)->periods([14, 30, 90], default: 30)
                ->compare(higherIsBetter: true)->sparkline(),
            Goal::make('quantity')->label(__('Quantity goal'))
                ->sum($mine, 'quantity')->target(100)->periods([14, 30]),
            Counter::make('custom')->label(__('Custom result'))
                ->data(fn (WidgetContext $context) => CounterResult::make(12)
                    ->compareTo(10)->sparkline([2, null, 4, 12])),
        ]),
    ]);
}
```

Widget names contain letters, digits, hyphens or underscores and are unique across the
whole Dashboard. Only Widget and nested Grid nodes belong in this schema. An empty schema
is valid. `label()`, `description()` and `authorize('ability')` are shared by all Widgets.
The Panel guard/access middleware and the additional Widget Gate run before any data,
query, target or formatter callback. Denied Widgets and empty Grid branches are omitted;
a direct denied read returns 403, an unknown Widget 404.

Counter and Goal accept `value(number|Closure)`, `count(builder|Closure, column: '*',
dateColumn: 'created_at')`, or `sum/avg/min/max(builder|Closure, column, dateColumn)`.
Numeric strings are normalized using NumberValue; zero is a value, null is absence, and
non-finite or invalid values fail. The last source setter wins. `formatUsing(fn ($number,
WidgetContext $context): string => ...)` formats non-null values and Goal targets; defaults
follow the effective Panel locale. Counter `appearance()` accepts `standard`, `compact`,
or `value-first`. Goal requires `target(number|Closure)`, unless `data()` returns a complete
`GoalResult::make($value, $target)`; combining both is an error.

For reuse, extend Counter or Goal and configure defaults in `protected setUp(): void`.
Each `make('unique-name')` creates an independent instance; fluent setters override defaults.
For a custom calculation use `data()` returning CounterResult or GoalResult. Automatic
`compare()`/`sparkline()` require an aggregate plus configured periods; they cannot infer
history from `value()` or `data()`. `CounterResult::compareTo()` and `sparkline()` provide
those values explicitly for custom results. A previous zero leaves the percentage absent;
Goal 120/100 remains 120%, with only the native progress fill clamped.

Periods are a non-empty list of distinct positive integers, with the first option as default
unless explicitly selected. One period shows context without a menu. Each Widget changes
its period through its own JSON GET; errors retain the confirmed data and period. There is
no persistence, polling or dashboard-wide period state.

**Time and query convention:** one immutable `now` per request in `app.timezone`; N calendar
days include today up to `now`, exclusively. The preceding N days end at the current start.
`WidgetContext` exposes request, Panel, now and nullable WidgetPeriod; the latter exposes
days, start/end, previousStart/previousEnd and timezone. Midnight bounds use date strings,
including for DATE columns. Datetime storage must follow the application's/connection's
calendar convention (normally UTC). No automatic UTC-storage/local-calendar conversion is
performed; use `data()` when storage conventions differ.

Helpers resolve lazy builders once and read copies with scopes, joins and host conditions
preserved. Group OR conditions yourself. Grouping, having, unions, distinct, limit and offset
are rejected, including when added by scopes; use `data()` for these sources. Columns must
be real columns, optionally qualified, rather than select aliases. A full Counter uses at
most three aggregate reads, with one grouped query for the daily series. Missing days use
zero for count/sum and null for avg/min/max; averages use all records, not averages of days.
SQLite is qualified. Daily SQL expressions are provided for MySQL/MariaDB/PostgreSQL and
SQL Server, but those drivers have not been integration-tested in this delivery.

For a new UI family, extend Widget, implement `type()` and protected `resolveData(WidgetContext):
array`, and register its renderer as described in the [frontend guide](frontend/README.md#widgets).
See the [DashboardPanel](../../apps/playground/app/Laraloop/Panels/Demo/DashboardPanel.php) and
[local Widgets](../../apps/playground/app/Laraloop/Widgets/) for runnable examples.

### Partition, Chart and TableWidget

The built-in catalog also includes `Partition`, `Chart` and `TableWidget`, under
`Laraloop\Widgets`. They use the same Grid placement, `setUp()` reuse, Gate, periods and local
reload path as Counter/Goal. No additional Panel routes or frontend host setup are required.

```php
use Laraloop\Widgets\{Partition, Chart, ChartSeries, TableWidget, WidgetContext};
use Laraloop\Tables\Table;
use Laraloop\Tables\Columns\{TextColumn, NumberColumn};

$mine = fn (WidgetContext $context) => Post::query()
    ->where('user_id', $context->request->user()->getAuthIdentifier());

Partition::make('status')->label(__('Posts by status'))
    ->count($mine)->groupBy('status')
    ->labels(['draft' => __('Draft'), 'published' => __('Published')])
    ->colors(['draft' => 'orange', 'published' => 'blue'])
    ->appearance('donut')->legendValues('both')
    ->periods([14, 30, 90], default: 30);

Chart::make('daily-posts')->label(__('Daily posts'))->periods([14, 30, 90])
    ->series([
        ChartSeries::make('current')->label(__('Current'))->count($mine),
        ChartSeries::make('previous')->label(__('Previous'))
            ->count($mine)->previousPeriod(),
    ]);

TableWidget::make('top-posts')->label(__('Top posts'))
    ->query(fn (WidgetContext $context) => $mine($context)
        ->orderByDesc('quantity')->orderBy('id')->limit(5))
    ->table(Table::make()->columns([
        TextColumn::make('title')->label(__('Title')),
        NumberColumn::make('quantity')->label(__('Quantity')),
    ]))
    ->periods([14, 30, 90], default: 30)
    ->link(__('View all posts'), fn (WidgetContext $context) =>
        url($context->panel->path().'/posts'));
```

Partition and ChartSeries expose `count/sum/avg/min/max` and `formatUsing()` with the same
arguments and aggregate-query restrictions described above. One grouped read resolves a
Partition; one read resolves each Chart series, never one read per day. Host scopes and the
original builders are preserved. They do not expose the scalar `value()` setter.

Partition requires `groupBy()` for aggregate sources. Appearance is `bar` (default) or `donut`;
legend values are `percentage` (default), `value` or `both`. Quantities must be finite and
nonnegative: null is absent, zero is valid, and a zero total shows the native empty state.
Percentages are computed on the server from the total, displayed with at most one decimal,
and not redistributed to force a rounded sum of 100%. Formatted value text never controls
geometry. Group identities stay separate from labels; null, an empty key and the string
`null` are distinct. Automatic groups sort by normalized key, with null last. Labels/colors
maps replace previous maps; unmatched keys retain defaults. Colors are `blue`, `teal`,
`green`, `orange`, `red`, `neutral`; defaults are stable by identity, not position.

Chart appearance is `line` (default), `area` or `bar`. `series()` requires distinct names and
preserves their declaration order. Without `groupBy()`, periods are required and the axis is
daily. With `groupBy()`, the server aligns the union of category keys. Missing automatic
count/sum values are zero; avg/min/max values are null. Zero and negative values are plotted;
null remains a gap. `previousPeriod()` requires periods: daily values align by position while
tooltips retain the actual dates; categories align by key. All series share one numeric axis,
so choose comparable units. PHP formats values, categories and actual dates; only generated
Y-axis ticks use the browser's native locale. Recharts owns keyboard and touch interaction.

For complete results, `Partition::data()` returns `PartitionResult::make($groups)` and
`Chart::data()` returns `ChartResult::make($categories, $series)`:

```php
PartitionResult::make([
    ['key' => 'draft', 'value' => 3, 'label' => __('Draft'), 'color' => 'orange'],
    ['key' => 'published', 'value' => 1, 'label' => __('Published')],
]);

ChartResult::make(
    [['key' => 'a', 'label' => __('First')], ['key' => 'b', 'label' => __('Second')]],
    [['key' => 'revenue', 'label' => __('Revenue'), 'color' => 'teal', 'points' => [
        ['key' => 'a', 'value' => 12.5, 'text' => '$12.50', 'label' => __('Actual date')],
        ['key' => 'b', 'value' => null],
    ]]],
);
```

Import these result classes from `Laraloop\Widgets`. Custom results retain their declared
order; duplicate keys and points referencing unknown categories fail. Missing custom Chart
points are null. Optional series `previousPeriod`/`periodLabel` and point `label` supply explicit
comparison context. `data()` and the automatic source setter replace each other; no replaced
query is executed. Chart `labels()` may override axis labels, but not the actual point dates.
Partition maps and its formatter also apply to custom results. ChartSeries has no separate
`data()`, authorization, period or endpoint.

TableWidget requires an Eloquent query and a Table definition. It reuses built-in and registered
Column cells without a Resource. The query owns ordering and limit, and retains eager loading,
`withCount`, selected attributes and explicit scope removals. Its optional period filters
`dateColumn` (default `created_at`) before the query limit; this filters records, not historical
changes to a cumulative quantity. There is no pagination count, selection, row navigation,
Action, sorting control or visibility preference. Search, filters, Action groups, `rowAction`
and `defaultSort` are rejected. Pagination settings and Column `sortable` flags have no effect.
The optional header link receives WidgetContext after authorization and remains available when
empty. Table uses compact native cells and scrolls horizontally inside its Card on narrow screens.

## Queued Actions and Operations

Commands can opt into the host's Laravel queue without changing callback signatures:

```php
use App\Models\Post;
use App\Services\RecalculatePostMetrics;
use Laraloop\Actions\Action;

Action::make('recalculate')
    ->authorize('update')
    ->queue(connection: 'database', queue: 'maintenance')
    ->action(function (Post $post): void {
        app(RecalculatePostMetrics::class)->run($post);
    })
    ->successMessage('Word count recalculated');
```

`queue(?string $connection = null, ?string $queue = null)` uses Laravel's configured
connection/queue defaults when omitted. It requires Panel database notifications and a
persisted Eloquent `Notifiable` actor recoverable through the Panel guard's UserProvider.
Install the explicit Operation migration as well as the host's native queue, failed job
and notification tables. Review migrations before running them:

```sh
php artisan vendor:publish --tag=laraloop-operations-migrations
php artisan migrate
php artisan queue:work database --queue=maintenance --tries=1 --timeout=60
```

The worker timeout must be below the connection's `retry_after` or visibility timeout.
The package never creates a table during a request. Supported connection drivers are
`database`, `redis`, `sqs` and `beanstalkd`; only database/SQLite has been qualified here.
`sync`, `null`, `deferred`, `background`, `failover` and unknown connections are rejected.
There is no synchronous fallback. Restart host workers when deploying changed definitions.

The normal Action POST validates the invocation and parameters, creates a `queued`
Operation, dispatches explicitly after commit, and returns to its origin with **Action
queued**. `successMessage()` describes the eventual outcome. Navigation/URL Actions cannot
be queued; Delete, Restore and ForceDelete retain their native applicability and policies.

The worker reconstructs the current Panel, exact Resource registration, optional Related
parent and local Action group. It rechecks the requester, policies, applicability and Form
parameters under a temporary Auth/Request/locale context. It does not restore a browser
session or serialize closures, models, builders or the original Request. Host query
callbacks must obtain identity at execution time rather than capture it during provider boot.

Bulk preparation and submission never materialize the selection. At consumption, manual
IDs must all resolve; a global selection uses current matching records minus exclusions.
The existing block/`skipUnauthorizedRecords()` behavior applies, then the callback receives
one Eloquent Collection. There is no chunking, implicit transaction, automatic resume or
per-record result. Hosts own memory limits and the idempotence of their side effects.
Queued bulk `form()` must receive a static Form, and `fillForm()` a static array; their
Closure variants are rejected. Other targets retain their current Form callbacks. Validated
parameters must contain only JSON-compatible scalar/null/array values, without files or
application objects. The worker revalidates them without applying new initial values.

A queued callback returns `void`/`null`, never an HTTP response or session Toast/Banner.
Each Operation can start only once, with one application attempt. Outcomes are `queued`,
`running`, `completed` or `failed`; a policy exclusion warning still means `completed`.
Failure does not promise rollback. A hard crash can leave a nonterminal Operation; there
is no watchdog or outbox. `queue:retry` is not a supported way to rerun a terminal Action;
submit a new authorized invocation instead.

After the outcome is stored, a separate native database Notification uses the accepted
connection, queue and locale. It has three delivery attempts and a 10-second backoff.
Retrying **that Notification job** never reruns the Action. Its UUID matches the Operation,
and duplicate delivery does not overwrite `read_at`. An enqueue failure is reported without
changing the completed outcome; no automatic recovery is promised without a queued job.

Following this notification marks it read, then opens the personal Operation in the same
Drawer, preserving the page and unsaved Form values. Back reloads the current filter's first
portion. Close/Back cancel pending detail reads. The detail shows the public result, status,
dates and derived duration, without private invocation data or an Operation polling timer.
Ordinary notifications and document links retain their existing behavior. Deleting a
notification does not delete its Operation.

## Temporal fields and filters

```php
use Laraloop\Forms\Fields\{Date, DateTime, Time};
use Laraloop\Tables\Columns\{DateTimeColumn, TimeColumn};
use Laraloop\Details\Entries\{DateTimeEntry, TimeEntry};
use Laraloop\Tables\Filters\{DateFilter, DateTimeFilter, TimeFilter, Operator};

Date::make('published_on')->min('2026-01-01')->max('2027-12-31')->rules(['nullable']);
DateTime::make('published_at')->timezone('Europe/Zurich')
    ->presentation('adaptive-bottom-sheet')->hourFormat('24h')
    ->timeIncrement(5)->timeOptionInterval(15)->rules(['nullable']);
Time::make('opens_at')->hasSeconds(false)->hourFormat('24h')
    ->min('08:00')->max('20:00')->increment(15)->rules(['nullable']);

DateTimeColumn::make('published_at')->timezone('Europe/Zurich');
TimeColumn::make('opens_at');
DateTimeEntry::make('published_at')->timezone('Europe/Zurich');
TimeEntry::make('opens_at');

DateFilter::make('published_on');
DateTimeFilter::make('published_at')->timezone('Europe/Zurich')
    ->operators([Operator::IS, Operator::IS_NOT, Operator::BEFORE, Operator::AFTER,
        Operator::IS_NULL, Operator::IS_NOT_NULL]);
TimeFilter::make('opens_at');
```

Declare an Eloquent `datetime` or `immutable_datetime` cast for `published_at`. Store `opens_at`
as an ordinary time string. The Form uses `YYYY-MM-DD`, local `YYYY-MM-DDTHH:mm:ss`, and
`HH:mm:ss`, respectively, or null. DateTime/Time also accept minute input, equivalent to
seconds `00`. Years are 0001–9999; impossible dates, DST gaps, offsets/epochs in Form input
and relative strings are rejected. DateTime input must remain within that year range after
conversion to the application timezone, for both Fields and Filters. `required`/`nullable`
remain host rules.

DateTime converts from the Field timezone to `config('app.timezone')` **on the server**, then
uses Eloquent `setAttribute()`, including casts/mutators. Database strings without an offset
are read in the application timezone; an explicit offset preserves its instant. Date and
Time never shift timezone. `timezone(null)` restores the application default at use time.
Column and Entry timezones are independent of the Field. Their default server text is a
localized date plus `H:i:s`, or only `H:i:s` for Time. The `<time>` machine value is ISO with
an explicit offset, or the clock string. `formatUsing($originalValue, $model)` changes only
text, not the machine value; null keeps the ordinary placeholder.

Seconds are enabled by default for Laraloop DateTime/Time. Hiding them changes editing only:
if the submitted local value equals the current prepared model value, fill does not rewrite
the attribute. This preserves stored fractions and either instant in a repeated autumn hour.
A real change at minute precision may reset seconds to zero. Missing keys are not filled.
For a **new** repeated local hour, PHP/Carbon's timezone resolution applies; there is no offset
selector. Store instants consistently (Laravel defaults to UTC): offset-free local database
strings cannot distinguish both occurrences by themselves. Microseconds are not editable.

`min()`/`max()` accept local strings or null and are inclusive server constraints, independent
of setter order. Inverted limits are configuration errors, including circular overnight Time
ranges. Limits do not distinguish repeated-hour offsets. Hour format defaults to `12h`;
DateTime `timeIncrement` accepts 1/5/10/15/30, and optional `timeOptionInterval` accepts
5/10/15/30/60 or null. Time `increment` accepts any positive integer. These UI steps/suggestions
do **not** enforce divisibility: a suggested 15-minute cadence still permits `10:07`.

Presentation defaults to Astryx `adaptive-native`; Date/DateTime also accept `popover`,
`bottom-sheet`, `native`, `adaptive-bottom-sheet`. Time also accepts `text-input`; its
`popover` is the native Astryx text control. Adaptation uses pointer capabilities, not the
shell breakpoint. Native OS pickers have their own limits; adaptive controls can retain the
Astryx surface for seconds/steps/suggestions. Forcing `native` does not guarantee every OS
supports those features. Laraloop does not normalize on blur or manage another input draft.

All three filters default to **IS only**; `operators()` enables the other comparisons shown
above. Date compares calendar days with `whereDate`. DateTime compares the selected second
(including stored fractions) and converts boundaries in PHP. Time uses native PowerSearch
minute precision: `10:07` includes `[10:07:00, 10:08:00)`. `HH:mm:00` is equivalent; nonzero
seconds in filter input are rejected. IS_NOT excludes null; BEFORE precedes the unit and
AFTER starts at the next unit. AFTER `23:59` is empty; upper domain boundaries are open.
`applyUsing()` receives a date string, a CarbonImmutable instant in the application timezone,
or an `H:i` clock string, respectively. Query grouping and authorized scopes remain intact.

Date/DateTime filters use native controls via the existing custom Filter registry; their
canonical tokens never convert through the browser timezone. The control's visible label is
hidden because PowerSearch already names the Field; its accessible name is retained.
Time uses the native PowerSearch editor. These adapters offer no Quick capability.
DateRangeFilter retains its existing contract.

`Form::validate()` returns local strings without converting all callback data. Automatic CRUD
and profile fill handle conversion; Action callbacks and custom Account `saveUsing()` that
own persistence also own interpretation of their validated local values. No implicit conversion
is added to those runners. PHP 8.3/Carbon and SQLite are the qualified local environment;
other host databases and physical OS pickers need their own verification.

## Private File and Image uploads

Resource Create/Edit forms (page, Dialog or panel, including Related) support one file per
Field. Configure an existing **private** Laravel Storage disk explicitly; no public storage
link is needed. The host owns the database columns and casts.

```php
use Laraloop\Forms\Fields\{File, Image};
use Laraloop\Tables\Columns\{FileColumn, ImageColumn};
use Laraloop\Details\Entries\{FileEntry, ImageEntry};

File::make('document')->disk('post_media')->directory('documents')
    ->acceptedFileTypes(['text/plain', 'application/pdf'])->maxSize(2 * 1024 * 1024)
    ->storeOriginalName('document_name')->storeSize('document_size')
    ->storeExtension('document_extension')->rules(['required']);
Image::make('cover')->disk('post_media')->directory('covers')->maxSize(2 * 1024 * 1024)
    ->storeAsJson()->mode('dropzone')->dimensions(maxWidth: 1600, maxHeight: 1600)
    ->rules(['nullable'])->pruneAtRemove()->pruneAtReplace();

FileColumn::make('document')->disk('post_media')
    ->originalNameAttribute('document_name')->sizeAttribute('document_size');
FileEntry::make('document')->disk('post_media')
    ->originalNameAttribute('document_name')->sizeAttribute('document_size');
ImageColumn::make('cover')->disk('post_media')->fromJson()->imageWidth(72);
ImageEntry::make('cover')->disk('post_media')->fromJson()->imageWidth(240);
```

The path field is a nullable string; mapped name/extension are nullable strings and size
is a nullable integer cast. A JSON field needs a nullable JSON column and an Eloquent
`array` cast. Its fixed keys are `path`, `originalName`, `size`, `mimeType`, `extension`;
JSON and separate metadata mappings are mutually exclusive. Null means no reference.
Both persistence and reading select their format explicitly; no shape inference occurs.

`maxSize()` is required and uses **bytes**, including the boundary. File requires exact
MIME types; Image defaults to JPEG/PNG/WebP and accepts only subsets, with optional positive
pixel bounds. The server checks actual upload bytes, independently of browser hints.
`mode()` accepts `input` (default) or `dropzone`. Directory defaults to `laraloop/files` and
must be relative. Metadata attributes cannot collide with participating Fields or other
file mappings. Laravel rules control presence: `required` accepts a trusted existing file
on keep and rejects removal; keep is not rechecked against new-upload limits. Absent Fields
are not overwritten. Nonparticipating Fields have no upload effects.

The browser sends a keep/remove/replace draft, never disk/path or trusted metadata. New
uploads use generated filenames after the **whole** Form passes validation. Inertia owns
multipart encoding; Edit uploads use POST with `_method=patch`. Empty lists survive through
the reserved `_laraloop_empty_arrays` marker; do not declare a Field with that name. File
choice remains local until Save, and Undo restores the persisted reference. Laravel/PHP
request-body limits still apply: configure `upload_max_filesize` and `post_max_size` above
your application limits, allowing multipart overhead.

FileColumn/FileEntry work independently of the Form. Download/preview URLs re-resolve the
current Resource component and record: Panel/viewAny plus view for Table/Detail, update
for Form; Related also verifies the parent and native relation. Table uses its index query,
Related uses common/local relation queries, and Detail retains its allowed trashed scope.
No transient list criteria are carried by file URLs. Responses are private/no-store with
nosniff, downloads are attachments, and preview streams only detected raster MIME types.
Denied row access removes the URL, not the row. Missing files return 404 and remain
replaceable in Edit. Image URL mode remains unchanged; `src()` and `disk()` are exclusive.

Cleanup is conservative. `pruneAtRemove()` and `pruneAtReplace()` default to false and are
independent opt-ins. Old files are removed only after confirmed persistence of the expected
reference and commit on the model connection. Pre-save failure cleans only newly generated
paths; uncertain SQL outcomes, failed afterSave, external rollback, deleted records and
references changed by hooks retain files. Cleanup failures use Laravel reporting and do
not turn an already successful save into an error. The host must not opt into pruning
shared files. There is no crash recovery, general garbage collector or pruneAtDelete.
Account/Action parameters, storage-backed Widgets, multiple uploads, SVG uploads and remote
imports are not supported.

## Many-to-many selection and relation readings

Declare ordinary Eloquent `tags()` / `author()` relationships on the source model and
register the destination Resources in the same Panel:

```php
use Laraloop\Forms\Fields\BelongsToMany;
use Laraloop\Tables\Columns\{BelongsToColumn, BelongsToManyColumn};
use Laraloop\Details\Entries\{BelongsToEntry, BelongsToManyEntry};

BelongsToMany::make('tags')->resource(TagResource::class)
    ->titleAttribute('name')->descriptionAttribute('description')
    ->query(fn ($query) => $query->where('active', true))
    ->rules(['nullable', 'max:12']);

BelongsToColumn::make('author')->resource(UserResource::class);
BelongsToManyColumn::make('tags')->resource(TagResource::class)
    ->width(320)->overflow(maxVisibleItems: 2);
BelongsToEntry::make('author')->resource(UserResource::class);
BelongsToManyEntry::make('tags')->resource(TagResource::class)->overflow(maxVisibleItems: 3);
```

Pass the registration key as the second `resource()` argument when the target Resource
is registered more than once. The model and ordinary relationship must match. The selector
uses the existing options endpoint, `Tokenizer` and `TypeaheadItem`; it cannot create Tags.
Lookup defaults are `minQueryLength(1)`, `debounceMs(150)`, `optionsLimit(10)` and
`hasEntriesOnFocus(false)`. Options use `titleAttribute`/`descriptionAttribute`; readings
use the destination Resource's `recordTitle()`. Neither uses `indexQuery()`.

Form values are lists of distinct nonempty **string association keys**, not route keys,
labels or model objects. `[]` explicitly clears; nullable `null` also clears. Standard Laravel `TrimStrings` and
`ConvertEmptyStringsToNull` middleware run first: empty or whitespace-only strings
therefore follow the nullable clear path, including ordinary detach authorization.
Validation checks the resulting values, not the raw HTTP payload. Omission
validates the current selection but does not sync it, including under `required`.
Nonparticipating Fields do neither. The Resource multipart path preserves empty arrays.
Searches and token changes do not write until Save.

The Resource common query and `viewAny` protect candidates and current labels. The Field
query further narrows new candidates; it does not invalidate an unchanged association or
prevent removing a still-consultable current record. An unavailable current association
keeps its key with a neutral label; removal is rejected while it cannot be consulted.
Group host `orWhere` clauses explicitly. Native scopes, eager loads and counts are preserved.

Only the association delta is authorized: `attachTag($user, $post, $tag)` / `detachTag(...)`
on the Post policy, and `attachPost($user, $tag, $post)` / `detachPost(...)` on the Tag policy.
Names follow model class basenames. A missing policy denies; a missing method on an existing
policy allows unless Gate decides otherwise. Existing explicit denials and Gate responses
are respected; target `update` is not required. Unchanged associations are not reauthorized.

Participating relationship Fields use one transaction on the source connection for
`fill`, `beforeSave`, model save and all relationship syncs. `afterSave` runs only after
success and sees refreshed associations; it is not an `afterCommit` hook for host-owned
transactions. Upload storage precedes model persistence; no old file is pruned on rollback,
and a new file is retained if database persistence is uncertain. This does not make the
filesystem transactional.

Readings work independently of the Form. They batch native memberships and common queries
per page, ignore partially loaded relations and sort by string association key. A missing
relationship displays a dash; an existing inaccessible one displays “Record inaccessible”.
`view` controls only the link to the correct registration and route key. Multiple readings use neutral, non-removable Astryx Tokens: real links when authorized,
non-interactive tokens otherwise. Lists wrap by default, with optional native overflow; relational `sortable(true)` is rejected.

Supported writes require one database connection, a unique ordinary pivot pair and a
pivot that accepts native ID-only `sync`. Unchanged pivot attributes/timestamps are retained.
Pivot editors, partitions, required extra pivot values, polymorphic/through relationships,
inline creation, relation Fields in Action/Account forms and relation TableWidgets are not
part of this API. Concurrent editing follows the host application's normal database policy;
there is no additional optimistic lock or retry layer.

## Associate and Dissociate for Related HasMany tables

`AssociateAction` selects existing records, including records assigned to another parent.
`DissociateAction` clears the native foreign key without deleting the record. Declare
Dissociate only when the foreign key is nullable and the domain permits an unassigned record.
The package does not infer this from a Form or inspect the database schema.

```php
use Laraloop\Actions\{AssociateAction, DissociateAction, EditAction, ViewAction};
use Laraloop\Relations\HasMany;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Table;

HasMany::make('notes')->resource(NoteResource::class)
    ->table(fn (Table $table) => $table
        ->standaloneActions([
            AssociateAction::make()->primary()
                ->table(Table::make()->columns([
                    TextColumn::make('title')->sortable(),
                ])->searchable(['title'])->defaultSort('title')->pagination(10, [10, 25])),
        ])
        ->rowActions([ViewAction::make(), EditAction::make(), DissociateAction::make()])
        ->bulkActions([DissociateAction::make()->skipUnauthorizedRecords()]));
```

Associate and Attach share one native Dialog and the same Table subset: columns, search,
sort and pagination. The default uses `recordTitle()` and the target Table search attributes.
No filters, row/bulk actions, queue or parameter Form are supported in the picker.
The description explains that choosing a record of another parent reassigns it.
Explicit choices survive page/sort/page-size changes; changing search clears the choice.

Associate candidates use the registered Resource's common query plus `AssociateAction::query()`;
`indexQuery()` and the local HasMany query do not apply. Restrict to free records with
`->query(fn ($query) => $query->whereNull('post_id'))` when needed. Group any `orWhere`
conditions yourself. Both the list and submission exclude trashed records; the list additionally
excludes current membership. Submitted route keys are resolved again on the server.
The same admissible catalog and declared Column authorize protected picker files.

The new parent must pass the existing `add{RelatedModel}` decision. Each changed target
must pass **update before its foreign key changes**; no create/delete/custom Action fallback
or old-parent policy is substituted. An already-current, still-admissible target needs no save.
Dissociate uses the configured Related dataset and existing `ids`/`all`/`excluded` selection,
with explicit update permission and active-record eligibility. Its bulk skip option skips only
policy denials. Without it, any denial blocks the command.

Both commands resolve, authorize and save within the parent's database transaction. They use
native HasMany/model saves and Eloquent events; exceptions or a false save roll back all database
writes. Resource beforeSave/afterSave hooks do not run. External observer effects cannot be
rolled back. Generic standalone commands remain unsupported on Related HasMany; existing CRUD,
custom record/bulk commands and Attach/Detach retain their behavior, including Detach of
trashed records explicitly present in a configured B2M dataset.

## HasOne: related Detail, Create and Edit

Declare an ordinary Eloquent HasOne in `Resource::relations()` to show its single
record directly inside the parent's tab. The target Resource must be registered in
that Panel; specify its registration name when the class is registered more than once.

```php
use Laraloop\Actions\CreateAction;
use Laraloop\Actions\EditAction;
use Laraloop\Details\Detail;
use Laraloop\Relations\HasOne;

public function relations(): array
{
    return [
        HasOne::make('profile')->label('Profile')->resource(ProfileResource::class)
            ->detail(fn (Detail $detail) => $detail->actions([EditAction::make()->primary()]))
            ->createAction(CreateAction::make()->primary()),
    ];
}
```

The optional `detail()` callback customizes a copy of the registered Resource's Detail.
Without it, that Detail is used unchanged. Only page Edit actions are supported in this
context, including actions declared on the Edit Form; incompatible commands or overlays
are configuration errors. Parent Detail actions remain independent. HasOne has no Table.

An empty relation shows an EmptyState. `createAction()` explicitly adds its Create link;
there is no implicit Create action. Create/Edit reuse the Resource Forms, validation,
Field options, upload pipeline and save hooks. The server fixes the foreign key and
makes the matching inverse BelongsTo read-only. Save and Cancel return to the parent's
tab without Table criteria. Declaring links does not authorize requests: parent view,
child viewAny, child create/update and the parent's `addProfile` policy govern access;
child view is required to read the tab, independently of update. Parent update is not
required. Direct authorized CRUD routes remain usable without a declared link.

The native relationship is preserved, then the registered Resource `query()` and local
HasOne `query()` are applied; `indexQuery()` is not inherited. Group caller `orWhere`
clauses so they respect the other conditions. A persisted child excluded by configured
criteria or policy is inaccessible, not empty. Create checks both native and configured
existence on GET and POST; `withDefault()` does not count as a persisted row. The host
must enforce uniqueness of the foreign key in its database for concurrent requests.

Only ordinary, same-connection HasOne targets without SoftDeletes are supported. No
replacement, deletion, association, custom commands, Table/bulk, overlay, one-of-many,
through or polymorphic relations are enabled by this declaration.

### Adaptive controls

The compiled package uses Astryx Core, Neutral and CLI 0.7.8. PowerSearch and Tokenizer
use their native touch sheets; mouse input keeps the popover even in a narrow viewport.
PowerSearch Done commits the full native draft in one list visit; Cancel keeps the
committed criteria. Tokenizer Save confirms its selection, while dismissal uses the
native discard flow. Relational options retain descriptions in the popover and show
labels in the sheet. More filters and View Options follow the same public compact-touch
rule as the CRUD Form. AppShell layout and explicit presentation settings stay separate.
