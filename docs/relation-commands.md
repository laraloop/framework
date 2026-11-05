# Attach, Detach, Associate and Dissociate

[Package guide](../README.md)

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
