# Relation Fields

Relation Fields select existing Eloquent records in Resource Create and Edit Forms. They use registered Resources for candidate scope and access. Saving the Form persists the association.

## BelongsTo

Suppose `Comment` has a nullable `post_id` foreign key and an ordinary `post(): BelongsTo` Eloquent relationship. Register `PostResource` in the same Panel, then add this Field to `CommentResource::form()`:

```php
use Laraloop\Forms\Fields\BelongsTo;

BelongsTo::make('post')
    ->label('Post')
    ->resource(PostResource::class)
    ->titleAttribute('title')
    ->placeholder('Search posts…')
    ->hasEntriesOnFocus()
    ->rules(['nullable']);
```

The Field name is the relationship method, not `post_id`. The Form value is the relationship's owner key as a string or null, independently of the model's route key. Free text does not assign a record. Use `required` and a non-nullable foreign key when a Comment must have a Post.

`resource(PostResource::class, registration: 'editorial')` resolves a particular registration when that Resource class is registered more than once. Missing or ambiguous registrations, mismatched models and unsupported relation types are configuration errors.

## Candidate search

`titleAttribute()` names the textual column searched and displayed. `descriptionAttribute()` adds optional result text. A local `query()` can narrow new candidates:

```php
use Illuminate\Database\Eloquent\Builder;

->query(fn (Builder $query) => $query->where('status', 'published'))
```

Append this to the Field only after adding `status` to Posts. The target Resource's common `query()` runs before the Field callback; `indexQuery()` is not inherited. Mutate the supplied builder and group any OR clauses. Lookup requires target `viewAny` but does not filter candidates by per-record `view` or require target `update`.

Defaults are `minQueryLength(1)`, `debounceMs(150)`, `optionsLimit(10)` and `hasEntriesOnFocus(false)`. Minimum length and result limit must be positive; debounce may be zero. The server enforces the limits independently of the browser. `hasEntriesOnFocus()` enables an empty-query initial list. There is no inline creation.

## Changing a parent

Assigning a new Post also checks `PostPolicy::addComment($user, $post)`. This applies on Create and when changing the parent on Edit. A missing parent policy denies access; a missing addition method on an existing policy allows only when Gate makes no other decision. A denial becomes a Field error before persistence.

An unchanged persisted choice can be retained even if the local candidate filter no longer includes it. If common scope or access prevents reading its title, it receives a neutral label. Submitting the same persisted key preserves it; application validation still applies. Clearing a nullable relationship does not request a new addition. Omitting an optional Field leaves the existing association unchanged.

## BelongsToMany

For a Post with an ordinary `tags()` Eloquent relationship, a Tag model with `name`, and a registered `TagResource`, use:

```php
use Laraloop\Forms\Fields\BelongsToMany;

BelongsToMany::make('tags')
    ->resource(TagResource::class)
    ->titleAttribute('name')
    ->hasEntriesOnFocus()
    ->rules(['nullable', 'max:12']);
```

The pivot must have a unique ordinary key pair, use the source connection, and support ID-only `sync`. Required extra pivot values and pivot editors are not supported. The selector can search existing Tags but cannot create them.

Values are lists of distinct, nonempty string association keys. `[]` or nullable null clears the selection. Omission validates the current selection but does not sync it. Standard Laravel string normalization runs before validation. Search and token changes write nothing until Save.

Only changed associations are authorized. For a Post–Tag pair, attachment checks `PostPolicy::attachTag($user, $post, $tag)` and `TagPolicy::attachPost($user, $tag, $post)`; removal checks the corresponding `detach` methods. A missing policy denies; an absent method on an existing policy allows unless Gate decides otherwise. Unchanged associations are not reauthorized, and target update permission is not required.

The local Field query narrows new choices. Existing unavailable associations retain their keys with neutral labels; removing one is rejected while it cannot be consulted. Participating relationship writes run with the source model save in a transaction. `afterSave` sees refreshed associations; see [Saving Records](saving-records.md).

## Read relations in Tables and Details

Reading a relationship does not require a matching Form Field. With `author()` and `tags()` relationships and their Resources registered, add these definitions to the respective Table or Detail:

```php
use Laraloop\Details\Entries\BelongsToEntry;
use Laraloop\Details\Entries\BelongsToManyEntry;
use Laraloop\Tables\Columns\BelongsToColumn;
use Laraloop\Tables\Columns\BelongsToManyColumn;

BelongsToColumn::make('author')->resource(AuthorResource::class);
BelongsToManyColumn::make('tags')->resource(TagResource::class)
    ->width(320)->overflow(maxVisibleItems: 2);

BelongsToEntry::make('author')->resource(AuthorResource::class);
BelongsToManyEntry::make('tags')->resource(TagResource::class)
    ->overflow(maxVisibleItems: 3);
```

Readings use the target Resource's `recordTitle()` and common query. A missing relation shows a dash; an existing inaccessible record shows “Record inaccessible”. Target `view` controls whether the label links to its correct registration and route key. Multiple values appear as non-removable tokens, wrapping by default, with optional overflow. Relational Columns reject `sortable(true)`.

## Scope and supported relationships

These Fields support ordinary, same-connection BelongsTo and BelongsToMany relationships in Resource CRUD. They do not support polymorphic or through relations, Action parameters, Account Forms or inline creation.

To open related datasets and manage associations from a parent tab, use [Related Resources](related-resources.md). Its `Laraloop\Relations\BelongsToMany` class is a separate declaration from `Laraloop\Forms\Fields\BelongsToMany`.
