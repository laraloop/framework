# Form composition

[Package guide](../README.md)

## Form composition

`Form::schema()` is the only Form composition API, for both flat fields and structured forms.
`Laraloop\Layouts` provides `Section`, `Card`, `Grid`, `Tabs`, `Tab` and `FormLayout`:

```php
return Form::make()->schema([
    Tabs::make('post')->schema([
        Tab::make('content')->label(__('Content'))->schema([
            Section::make('content')->label(__('Post content'))->schema([
                FormLayout::make()->direction('horizontal-labels')->schema([
                    Text::make('title')->label(__('Title'))->rules(['required']),
                ]),
            ]),
        ]),
        Tab::make('publication')->label(__('Publication'))->schema([
            Grid::make()->columns(['minWidth' => 220, 'max' => 2])->schema([
                Select::make('status')->label(__('Status'))->options([
                    'draft' => __('Draft'), 'published' => __('Published'),
                ])->rules(['required']),
                Date::make('published_on')->label(__('Published on'))->rules(['nullable']),
            ]),
            Checkbox::make('is_featured')->label(__('Featured')),
        ]),
    ]),
]);
```

Form, Section, Card and Grid accept fields and compatible containers. At most one Tabs group is allowed, directly at the Form root. Tabs accepts only Tab; no container or Tab can nest another Tabs. FormLayout accepts fields and nested FormLayout groups only. Field names are
unique throughout the complete definition, including excluded fields. Section/Tabs keys must
be nonempty and unique among siblings; Tab keys must be unique within their group.
Containers emptied by participation rules are omitted.

The payload has `schema`, flat `values` and `maxWidth`, with no `fields` alias. Field nodes add `kind: "field"`
to the existing FieldData; containers have their own `kind` and nested `schema`. Layout does
not prefix input or error names. Custom field renderers retain the same contract.

Resource and Action forms share the same composer. Page and Action parameter Forms use
Inertia `useForm`; Resource Forms in Dialog/panel use `useHttp` for their JSON transport.
Main tabs live in the container header, while the footer submit targets the same HTML form.
Tabs are local, keep inactive controls mounted but hidden, and make no request when changed.
After each failed submission, the first field error in schema order opens its tab and receives
focus. Error dots derive from the existing errors; manual tab changes remain free afterward.
Arrow keys move tab focus; Enter/Space activates the focused tab, following Astryx.

Consecutive ordinary fields use a native vertical FormLayout without an implicit Card. Explicit directions are
`vertical` (default), `horizontal` (one track per field, **no wrapping**) and `horizontal-labels`
(labels beside compatible controls, native vertical fallback at viewport ≤480px).
Use responsive Grid for reflow; each direct child stays a separate cell. Checkbox retains its
own native label arrangement. No corrective CSS or field-specific layout adapter is added.
Only the Form body is limited by `Form::maxWidth(?int $value)`: default 720px, a positive integer for a different limit, or null for no limit. Header, tabs and footer remain full width. Detail has no Form width limit.

Section and Card map directly to their native Astryx components, with optional label and description.
No surface is added around a Grid or FormLayout. Card is explicit and can wrap an entire Grid
without a heading. Native Section nesting inside Card retains Astryx's inset/border behavior;
choose the declared composition instead of corrective wrappers or CSS.

```php
Form::make()->maxWidth(1120)->schema([
    Card::make()->schema([
        Grid::make()->columns(['minWidth' => 320, 'max' => 2])->schema([
            Section::make('content')->label(__('Content'))->schema([$this->titleField()]),
            Section::make('publication')->label(__('Publication'))->schema([
                Date::make('published_on')->rules(['nullable']),
            ]),
        ]),
    ]),
]);
```

Explicit FormLayouts can be nested without wrappers between the declared groups:

```php
FormLayout::make()->schema([
    Text::make('title')->label(__('Title')),
    FormLayout::make()->direction('horizontal')->schema([
        Select::make('status')->options(['draft' => __('Draft'), 'published' => __('Published')]),
        Date::make('published_on'),
    ]),
    Checkbox::make('is_featured'),
]);
```

`description(string)` and `labelTooltip(string)` are separate optional Field metadata. Explicit
configuration overrides extension defaults, including an explicit empty string. Custom renderers
forward them to their compatible native controls; the value/change/error contract stays unchanged.
Text, Select and Date support both; Checkbox supports description only in the selected Astryx release.
A description is never converted into a tooltip by the selected layout.

Grid accepts a positive fixed column count or `['minWidth' => 220, 'max' => 3, 'repeat' => 'fit']`.
`max` and `repeat` are optional; omitted repeat uses native `fill`. Without max, minWidth may
exceed a narrow container, so use minWidth/max for examples intended to reach mobile.
After participation, Form defaults to `end` for only direct Field children and `stretch`
otherwise; `align('start' | 'center' | 'end' | 'stretch')` overrides either default.
Grid cells remain direct: no implicit FormLayout per field. Alignment applies to the entire
Field, including its status message, rather than the control baseline. Fixed columns and
horizontal FormLayout do not promise reflow. Nested horizontal-labels uses native behavior;
not every direction/control combination is guaranteed. GridSpan is not exposed.

## Check numbers and dates before saving

A number, date or time control can reject the text you just entered. If you
save or press Enter immediately, the server can receive the previous value.
For example, replacing a quantity of 10 with `-` can save 10 and show **Saved**.
Changing the day of a DateTime and entering `25:00` can save the new day with
the previous time.

Correct the field before submitting. Check that the error clears and that
the control shows the value you intended. After saving, reopen the record
and verify the stored number or both parts of the DateTime. If you already
submitted the rejected input, edit the record again to correct it.

## Adaptive controls

PowerSearch and Tokenizer
use their native touch sheets; mouse input keeps the popover even in a narrow viewport.
PowerSearch Done commits the full native draft in one list visit; Cancel keeps the
committed criteria. Tokenizer Save confirms its selection, while dismissal uses the
native discard flow. Relational options retain descriptions in the popover and show
labels in the sheet. More filters and View Options follow the same public compact-touch
rule as the CRUD Form. AppShell layout and explicit presentation settings stay separate.
