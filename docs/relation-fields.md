# Relation fields and readings

[Package guide](../README.md)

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
