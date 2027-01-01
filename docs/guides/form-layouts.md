# Form Layouts

Use layout containers to group Fields without changing their names or validation. A flat schema is enough for a small Form; add structure where it makes the editing task clearer.

## Sections and Cards

In `PostResource::form()`, return this Form after adding the imports. The model needs the existing `title` column and a nullable text `excerpt` column:

```php
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Fields\Textarea;
use Laraloop\Forms\Form;
use Laraloop\Layouts\Card;
use Laraloop\Layouts\Section;

return Form::make()->schema([
    Card::make()->schema([
        Section::make('content')->label('Post content')->schema([
            Text::make('title')->label('Title')->rules(['required', 'max:200']),
            Textarea::make('excerpt')->label('Excerpt')->rules(['nullable', 'max:2000']),
        ]),
    ]),
]);
```

Section has a local key, label and optional `description()`. Card adds an explicit surface; its label and description are optional. Consecutive Fields otherwise use a vertical layout without an implicit Card.

## Grid

Use a Grid for columns that adapt to available space. Place this container in the Form schema and add its imports. Both attributes need string columns:

```php
use Laraloop\Forms\Fields\Select;
use Laraloop\Forms\Fields\Text;
use Laraloop\Layouts\Grid;

Grid::make()->columns(['minWidth' => 260, 'max' => 2])->schema([
    Text::make('title')->label('Title')->rules(['required', 'max:200']),
    Select::make('status')->label('Status')
        ->options(['draft' => 'Draft', 'published' => 'Published'])
        ->rules(['required']),
]);
```

Every direct child is a cell. `columns(2)` creates two fixed columns; the `minWidth`/`max` form can reflow. Use `max` with the minimum for layouts intended for narrow screens. Optional `repeat` accepts `fill` (default) or `fit`.

`align('start' | 'center' | 'end' | 'stretch')` controls cell alignment. In a Form, a Grid containing only direct Fields defaults to `end`; other compositions default to `stretch`. Alignment includes descriptions and errors, not just input baselines. GridSpan is not exposed.

## FormLayout

For labels beside their controls, put this container in the schema:

```php
use Laraloop\Forms\Fields\Text;
use Laraloop\Layouts\FormLayout;

FormLayout::make()->direction('horizontal-labels')->schema([
    Text::make('title')->label('Title')->rules(['required', 'max:200']),
]);
```

Directions are `vertical`, `horizontal` and `horizontal-labels`. Horizontal gives each Field a track without wrapping; use Grid for reflow. Horizontal labels use the native compact fallback for compatible controls. Checkbox keeps its own label arrangement.

FormLayout accepts Fields and nested FormLayouts. It does not accept arbitrary Cards, Sections or Grids.

## Tabs

Use one Tabs group directly at the Form root. This example replaces the Resource Form body; it needs `title` and nullable `editor_note` columns:

```php
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Fields\Textarea;
use Laraloop\Forms\Form;
use Laraloop\Layouts\Tab;
use Laraloop\Layouts\Tabs;

return Form::make()->schema([
    Tabs::make('post')->schema([
        Tab::make('content')->label('Content')->schema([
            Text::make('title')->label('Title')->rules(['required', 'max:200']),
        ]),
        Tab::make('editorial')->label('Editorial')->schema([
            Textarea::make('editor_note')->label('Editor note')->rules(['nullable']),
        ]),
    ]),
]);
```

Tabs contains only Tab children. Nested Tabs and multiple root Tabs groups are not supported. Switching tabs is local and does not submit or fetch data. Inactive controls remain mounted; validation can reveal the tab containing the first error.

## Composition rules

Form, Section, Card, Grid and Tab accept Fields and compatible containers. Section and Tabs keys must be nonempty and unique among siblings; Tab keys are unique within their group. Field names remain unique across the entire Form, including operation-specific Fields. Empty containers are omitted after participation rules are applied.

Use the same `schema()` method for each container. A layout changes presentation, not the value structure or [save cycle](saving-records.md). Detail supports a smaller set of [reading layouts](details.md#sections-cards-and-grid).
