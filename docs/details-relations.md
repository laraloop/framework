# Detail and related records

[Package guide](../README.md)

## Structured Detail and HasMany relations

`Detail::schema()` is the only Detail composition API, including flat lists. It accepts Entry,
`Laraloop\Layouts\Section`, `Laraloop\Layouts\Card` and `Laraloop\Layouts\Grid` nodes in declaration order:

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
Section/Card/Grid can be nested. Card uses `Card::make()->schema([...])`, with optional
`label()` and `description()`. Unsupported nodes and invalid declarations fail with configuration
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
and record/bulk commands, plus the explicit [Associate preset](relation-commands.md#associate-and-dissociate-for-related-hasmany-tables). Generic standalone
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
