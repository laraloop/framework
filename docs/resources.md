# Resources, values and persistence

[Package guide](../README.md)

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

## Record titles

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

## Resource save hooks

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
