# Details

A Detail presents one persisted record. It combines readable Entries and layout containers, with its own Actions. Configure it independently from the Resource's Table and Form.

## Define the Detail

Add these imports and method to `PostResource.php` from [Quick Start](quick-start.md):

```php
use Laraloop\Actions\EditAction;
use Laraloop\Details\Detail;
use Laraloop\Details\Entries\TextEntry;

public function detail(): Detail
{
    return Detail::make()
        ->schema([
            TextEntry::make('title')->label('Title'),
        ])
        ->actions([EditAction::make()->primary()]);
}
```

`schema()` accepts an ordered list. Entry keys must be unique across the entire Detail, including nested containers. Use [Entries](entries.md) to choose the appropriate presentation for each value.

Access still requires the Resource's common query scope and policy. Declaring an Edit link does not authorize its endpoint; see [Authorization](authorization.md).

## Sections, Cards and Grid

For a Post with a `published_on` date attribute and model cast, replace the schema with two grouped areas. Add these imports to the Resource:

```php
use Laraloop\Details\Entries\DateEntry;
use Laraloop\Details\Entries\TextEntry;
use Laraloop\Layouts\Grid;
use Laraloop\Layouts\Section;

->schema([
    Grid::make()->columns(['minWidth' => 320, 'max' => 2])->schema([
        Section::make('content')->label('Content')->schema([
            TextEntry::make('title')->label('Title'),
        ]),
        Section::make('publication')->label('Publication')->schema([
            DateEntry::make('published_on')->label('Published on'),
        ]),
    ]),
])
```

This fluent fragment continues `Detail::make()`. `Section::make('key')` supports a label, description and nested schema. Section keys must be nonempty and unique among siblings. `Laraloop\Layouts\Card::make()` supplies a Card container with optional `label()` and `description()`; use `schema()` for its children. Section, Card and Grid may be nested.

Grid defaults to one column. `columns(2)` requests two fixed columns. Responsive settings accept a positive `minWidth`, an optional positive integer `max` and `repeat` of `fill` or `fit`. Each direct child occupies one cell. Grid preserves stretch alignment unless you set `align('start')`, `center`, `end` or `stretch`.

Consecutive Entries form a metadata list. Flat labels sit beside values on desktop and above them on mobile. Inside grouped containers, labels sit above values. Use these layouts to group information rather than reproducing a Form: Details do not accept Fields or Form tabs.

## Actions and Related tabs

`actions()` declares Actions local to this Detail. Replacing Table row Actions does not change this list. See [Actions](actions.md#choose-the-surface) for record commands and [Action Presentations](action-presentations.md) for supported overlays.

Declare `relations()` on the Resource to add [Related tabs](related-resources.md) beside the main Detail. Those tabs load only their active content and apply their own relationship dataset and authorization rules.
