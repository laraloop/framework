# Related Resources

Related tabs let readers move from a parent record to its related records. Declare them in the parent Resource's `relations()` method. The target Resource must already be registered in the same Panel.

## HasMany

Give Post an ordinary Eloquent `comments()` HasMany relationship and register `CommentResource`. Add this method and imports to `PostResource.php`:

```php
use Laraloop\Relations\HasMany;
use Laraloop\Tables\Table;

public function relations(): array
{
    return [
        HasMany::make('comments')->label('Comments')
            ->resource(CommentResource::class)
            ->table(fn (Table $table): Table => $table
                ->defaultSort('created_at', 'desc')
                ->pagination(default: 10, options: [10, 25, 50])),
    ];
}
```

The relationship name must be a PHP identifier and URL segment; `edit` is reserved. Names must be unique. Specify `registration: 'moderation'` in `resource()` if needed to identify one registration of the target class.

The child Resource supplies the default Table. A `table()` callback customizes a local definition; a supplied Table replaces it. Setters replace individual lists rather than merging Columns or Actions by name.

## Dataset and access

A Related dataset starts from the native Eloquent relationship. The child's common `query()` runs next, followed by the optional local relation `query()`. Child `indexQuery()` is not inherited. Callbacks mutate the supplied builder; group host OR conditions so they respect the surrounding scope.

Opening the tab requires Panel access, parent `viewAny`, common scope and `view`, then child `viewAny`. A child list denial hides the tab and denies direct requests. Per-record `view` controls access to a child Detail; it does not remove rows from an otherwise authorized SQL list.

Related Tables support search, Filters, sort, page size, selection and View options. Confirmed criteria live in the URL. Switching tabs restarts their defaults; invalid supported criteria produce contextual feedback without a child list query.

## Related Create, View and Edit

HasMany reuses the child's Forms and Detail. Its effective Table may declare Create, View and Edit, plus supported record and bulk commands. Customize each Action group independently. Generic standalone commands and generic links are omitted in this context.

Create requires child `create` and parent `addComment` for a Comment, in addition to the parent and child list access. Edit requires child `update`; parent `update` is not required. The server fixes the parent foreign key, even if the request forges or omits it. A matching inverse BelongsTo Field remains selected and disabled.

Create and Edit return to the canonical Related tab after Save or Cancel, with default list criteria. A child Detail reached here does not expose another level of relation tabs. Record commands use their actual Table, Detail or Edit definition; unsaved Edit inputs are not saved by an Action. List-origin commands preserve validated criteria unless the callback returns an explicit redirect.

## HasOne

For a Post with an ordinary `summary()` HasOne relationship and a registered `SummaryResource`, declare:

```php
use Laraloop\Actions\CreateAction;
use Laraloop\Actions\EditAction;
use Laraloop\Details\Detail;
use Laraloop\Relations\HasOne;

HasOne::make('summary')->label('Summary')->resource(SummaryResource::class)
    ->detail(fn (Detail $detail) => $detail->actions([EditAction::make()->primary()]))
    ->createAction(CreateAction::make()->primary());
```

Place it in `relations()`. The tab displays the child Detail directly; there is no Table. An empty relation shows an empty state. Create is only offered when `createAction()` is declared. Create/Edit reuse the child Forms and fix the parent foreign key.

Only page Edit Actions are supported on the child Detail and Edit Form. Read requires child `view`; writes use child `create`/`update` and the parent's `addSummary` addition decision where applicable. A persisted child excluded by query or policy is inaccessible, not an empty relation.

Use a database unique constraint on the foreign key to handle concurrent creation. HasOne supports ordinary same-connection models without SoftDeletes. It does not support replacement, deletion, association commands, overlays, one-of-many, through or polymorphic relations.

## BelongsToMany: Attach and Detach

For a Post–Tag relationship with a unique pivot pair on the same database connection, import the relation declaration from `Laraloop\Relations`, not the identically named Form Field:

```php
use Laraloop\Actions\AttachAction;
use Laraloop\Actions\DetachAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Relations\BelongsToMany;
use Laraloop\Tables\Table;

BelongsToMany::make('tags')->label('Tags')->resource(TagResource::class)
    ->table(fn (Table $table) => $table
        ->standaloneActions([AttachAction::make()->primary()])
        ->rowActions([ViewAction::make(), DetachAction::make()])
        ->bulkActions([DetachAction::make()]));
```

This tab supports View, Attach and Detach. View opens the target's ordinary Detail. Contextual Create/Edit and other inherited Actions are unavailable here.

Attach opens a record-picker Dialog, excluding existing membership. Its default Table uses the target title and declared searchable attributes. `AttachAction::table()` accepts a Table with Columns, search, sort and pagination, but no Filters or Action groups. `query()` narrows candidates after the target common query. It does not inherit the local relation query or `indexQuery()`.

Selection uses explicit route keys across pages. Changing search clears it; sort and page size preserve it. Cancel writes nothing. Attach checks every selected candidate and uses `syncWithoutDetaching`; Detach removes pivot links without deleting Tags. Both check the [two-sided attach/detach policy decisions](relation-fields.md#belongstomany). Bulk Detach blocks on denial unless `skipUnauthorizedRecords()` is explicitly enabled.

## Associate and Dissociate

HasMany can select existing children with `AssociateAction`, including children currently assigned to another parent. `DissociateAction` clears their foreign key without deleting them. For Comments with a nullable `post_id`, customize the HasMany Table:

```php
use Laraloop\Actions\AssociateAction;
use Laraloop\Actions\DissociateAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Tables\Table;

->table(fn (Table $table) => $table
    ->standaloneActions([
        AssociateAction::make()->query(fn ($query) => $query->whereNull('post_id')),
    ])
    ->rowActions([ViewAction::make(), DissociateAction::make()])
    ->bulkActions([DissociateAction::make()]))
```

The fluent fragment continues the HasMany declaration. Here the candidate query deliberately limits choices to unassigned Comments. Without that condition, Associate can reassign a Comment. Its picker has the same Table subset as Attach.

Associate requires the new parent's addition permission and each changed child's `update` before changing the foreign key. Dissociate requires child `update` and an active record in the Related dataset. Declare it only when both the schema and domain allow an unassigned child. Bulk Dissociate can opt into `skipUnauthorizedRecords()` for policy denials.

Association commands resolve, authorize and write within a database transaction. They preserve native model events but do not call Resource save hooks. External observer effects are not made transactional. See [Actions](actions.md) for the ordinary command lifecycle.
