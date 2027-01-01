# Tables

A Table defines the list of records on a Resource's Index page: what each row shows, how readers find records and which Actions they can run.

## Define the Table

Add these imports and method to the `PostResource` from [Quick Start](quick-start.md):

```php
use Laraloop\Actions\CreateAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Table;

public function table(): Table
{
    return Table::make()
        ->columns([
            TextColumn::make('title')->label('Title')->sortable(),
        ])
        ->searchable(['title'])
        ->defaultSort('title')
        ->pagination(default: 25, options: [10, 25, 50])
        ->standaloneActions([CreateAction::make()->primary()])
        ->rowActions([ViewAction::make(), EditAction::make()]);
}
```

Declare [Columns](columns.md) for attributes on the model. Setters such as `columns()` and `rowActions()` replace the corresponding list; they do not merge definitions by key. Action groups are independent.

## Search and sorting

`searchable()` names the database columns searched by the Table's search control. The entire entered phrase is matched across those columns with grouped OR conditions; `%`, `_` and `!` are treated literally. Case sensitivity follows the database collation. Use direct columns, not relation paths. This search is separate from the Panel's [global search](navigation.md#global-search).

`sortable()` makes a Column available for user sorting. `defaultSort('title', 'asc')` defines the initial order; `desc` reverses it. Without a default, the model's primary key is sorted ascending. Table sorting replaces preceding query order clauses and adds the primary key as a stable tie-breaker. Configure list ordering here rather than relying on `orderBy()` inside the Resource query.

[Filters](filters.md) add typed conditions alongside search. Search, filters, sort and pagination are reflected in the URL, so reload and browser history restore the confirmed criteria.

## Pagination

`pagination(default: 25, options: [10, 25, 50])` controls page size. Supply distinct positive integers and include the default in the options. An unsupported `per_page` or other invalid supported criterion produces feedback without querying the list; Reset returns to the base list.

Changing sort or page size starts at page one. Pagination preserves confirmed criteria. Page size changes preserve selection, including a selection that spans more than one page.

## View options

Readers can show or hide Columns, reorder them with the available controls, choose compact, balanced or spacious density, and freeze the first Column or the final Actions Column. At least one data Column stays visible. The Actions Column is available only when the Table has row Actions; first-Column freezing is suspended on mobile.

These are local viewing preferences for the current Index. They are reset when leaving the page or reloading. There is no persistent preference store or interactive Column resize API. Use `width()` and `minWidth()` for authored [Column dimensions](columns.md#column-width).

## Selection and Actions

A Table with bulk Actions displays selection controls. Selecting records replaces the ordinary toolbar with bulk Actions. Readers can select explicit records or every record matching the confirmed criteria, then exclude individual records. The server resolves the selection across pages; it does not treat the visible page as the entire dataset.

Declare commands in `bulkActions()`, per-record Actions in `rowActions()`, and Create or standalone Actions in `standaloneActions()`. To activate a row through a declared Action, set `rowAction('view')` using that Action's name. See [Actions](actions.md#choose-the-surface) for authorization and availability.

The same Table controls are used in supported [Related Resources](related-resources.md). Their dataset starts from the relationship, so their rows and selection remain scoped to the parent.
