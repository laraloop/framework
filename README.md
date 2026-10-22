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
