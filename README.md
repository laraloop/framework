# Laraloop PHP package

Define administration resources in PHP and render them through Inertia and Astryx.
The Foundation supports Index, Create, Detail and Edit, with Laravel validation and policies.

## Host integration

The package targets PHP 8.3 and Laravel 13. Its service provider is discovered by Laravel.
For the complete working installation, follow the [Playground guide](../../apps/playground/README.md).
Composer uses a local path repository there; no private registry or release has been published.

Define a `Laraloop\Resources\Resource` with protected static `$key`, `$slug` and `$model`,
and implement `label(): string`, `table(): Table`, `form(FormContext $context): Form` and
`detail(): Detail`. See the complete [PostResource](../../apps/playground/app/Laraloop/PostResource.php).
The surfaces are independent:

```php
use Laraloop\Forms\Fields\{Checkbox, Date, Select, Text};
use Laraloop\Forms\{Form, FormContext};

public function form(FormContext $context): Form
{
    return Form::make()->fields([
        Text::make('title')->label(__('Title'))->rules(['required', 'max:200']),
        Select::make('status')->label(__('Status'))
            ->options(['draft' => __('Draft'), 'published' => __('Published')])
            ->rules(['required']),
        Date::make('published_on')->label(__('Published on'))->rules(['nullable']),
        Checkbox::make('is_featured')->label(__('Featured')),
    ]);
}
```

`Table::make()->columns([...])` accepts `TextColumn`, `DateColumn` and `BooleanColumn` from
`Laraloop\Tables\Columns`. `Detail::make()->entries([...])` accepts the corresponding
`TextEntry`, `DateEntry` and `BooleanEntry` from `Laraloop\Details\Entries`.
Text and Date presentations accept `formatUsing(fn ($value, $record): ?string => ...)`.
Date preserves its separate canonical `YYYY-MM-DD` value. Null is presented as an em dash;
booleans are localized text. Presentation does not change sorting or authorization.

Define a `Laraloop\Panels\Panel` with static `$key`, `$path`, optional `$guard` (default `web`),
and `label()` / `resources()` methods. Register it in the host provider:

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
Record lookup uses the Eloquent route key inside the common query. Lists paginate 20 records
with the primary key appended as a stable ordering criterion. There is no delete endpoint.

## Values and persistence

`FormContext` contains the operation (`create` or `edit`) and model. Override `createForm()`
or `editForm()` to replace the common form completely. `onlyOnCreate()` / `onlyOnEdit()` remove
a field from presentation, validation and assignment for the other operation.

Fields add structural Laravel rules; `rules([...])` adds application rules. Flat attributes are
supported. Text edits strings, Select uses string-valued options, Date uses `YYYY-MM-DD` or null,
and Checkbox uses booleans. Text maps an initial null to an empty string. Laravel's normal
empty-string normalization applies on submission. Only participating validated fields are assigned,
through Eloquent attributes; the controller saves once after complete validation. The host remains
responsible for ownership/defaults, policies, casts and model events.

Validation uses normal Laravel/Inertia redirects. The form retains invalid input, focuses the first
invalid control, and resynchronizes with server-confirmed values after success. Switching panel,
registration, operation or record creates a distinct form instance. Astryx owns native DateInput
draft behavior; there is no general client validator or blur coordinator.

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
use Laraloop\Tables\Filters\{SelectFilter, BooleanFilter, DateRangeFilter};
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
                ->operators(['is', 'is_not', 'is_one_of', 'is_not_one_of']),
            BooleanFilter::make('is_featured')->label(__('Featured')),
            DateRangeFilter::make('published_on')->label(__('Published on'))
                ->operators(['between', 'not_between', 'is_null']),
        ]);
}
```

`searchable()` searches the whole phrase across declared attributes using a grouped OR.
Multiple conditions, including repeated filters, combine with AND. `%` and `_` in search text
are literal characters. Matching case and collation follow the database. Filter keys must be
unique and cannot use the reserved search key `__search`.

`operators()` is optional: Select and Boolean expose only `is` by default; DateRange exposes
only `between`. An explicit list exposes exactly those operators and starts with its first one.
Select supports `is`, `is_not`, `is_one_of`, `is_not_one_of`; Boolean supports `is`; DateRange
supports `between`, `not_between`. All three also support explicitly enabled `is_null` and
`is_not_null`. Negations follow SQL NULL semantics and do not include NULL records.
Missing values, empty lists, undeclared options and reversed ranges are errors. `"0"` is a valid
Select choice and Boolean `"0"` becomes false. DATE endpoints are inclusive UTC calendar days;
relative dates and application timestamps are outside this contract.

`defaultSort(attribute, direction)` accepts a trusted PHP attribute, including a hidden one.
Only `sortable()` columns accept browser sort parameters. The final order replaces previous
query orders and appends the primary key ascending as a tie breaker, unless it is already the
primary order. Without a default, ordering uses the primary key ascending. Pagination stays
at 20 rows, performed in SQL after validation and all criteria.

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

For a custom editor, subclass a Filter and override protected `valueDefinition(string $operator)`
to return `['type' => 'custom', 'editor' => 'app:my-filter', 'props' => [...]]` for selected operators.
The host registers `{ Editor, getString }` through `configure({ registerFilter })`.
`FilterEditorProps<TProps>` preserves the native custom editor props and adds the PHP `props`;
`FilterRegistration<TProps>` types the registration. Values are JSON strings; the backend decodes
them before the inherited `validationRules()` and normalization. `getString(value, props)` renders
the token summary. Native controls require no frontend registry entry.
See the [segmented PHP filter](../../apps/playground/app/Laraloop/Filters/SegmentedSelectFilter.php)
and [React editor](../../apps/playground/resources/js/extensions/SegmentedSelectEditor.tsx).
No editor is loaded from a browser-supplied module name; registrations belong to each app runtime.
