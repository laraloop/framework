# Tables and filters

[Package guide](../README.md)

## Resource icons and table presentation

Override the optional Resource method to add a navigation icon:

```php
public function icon(): ?string
{
    return 'app:posts';
}
```

The default is `null`. Register `app:posts` in `createLaraloopApp({ theme: { icons } })`, using
the same catalog as action icons. Authorized navigation retains its label in the collapsed sidebar.
The shared shell persists across Inertia visits within a Panel. Use document links between
Panels; the middleware also reloads the document for an Inertia visit across that boundary,
combining Panel identity with the native asset version. The destination runs its own bootstrap. Index, Detail, Related and Form keep header/footer visible
while their content scrolls, including mobile. Inertia restores native scroll regions through history.
Sidebar width (260px initially, 220–420px range) and collapse persist through Astryx per Panel.
The TopNav offers Light/Dark/System, stored locally per Panel; System follows OS changes live.
These are browser preferences, not account settings. Selected rows retain checkboxes and accessible
state without a dedicated selection background.

The Index and Related toolbar offers simple search, configured quick filters, **Advanced search** (native PowerSearch) and **View options**. Users can hide/show data columns,
move them with arrows, choose compact/balanced/spacious density and freeze the first visible
data column or the trailing action column. End is unavailable when there are no row commands. At least one data column remains visible. Selection and action columns stay outside
these settings; no action column is rendered when the current page has no visible row commands.
PHP column names such as `_actions` remain valid and retain their public cell/sort identity.

View settings stay local to the current Index across filters, sorting, pagination and commands.
Changing Resource or leaving the Index resets them; reload does too. No URL, database or storage
preference is added. On mobile, start sticky is suspended; the compact action column can
remain sticky. End sticky is suspended while the record panel is open. Preferences are retained.
Selection replaces the ordinary toolbar with a muted bulk band: commands on the left and
selection controls on the right, wrapping as space requires. PHP resolves each Action's
position independently of `iconButton()`. By default, the primary header Action stays inline;
secondary header Actions use **Actions**; bulk Actions are inline on desktop and in **Bulk actions**
on mobile; row View/Edit presets are inline on desktop, with other row Actions in **More actions**.
All row Actions default to the adaptive menu on mobile. Inline buttons preserve their configured
label/icon appearance; menu items always show a label.

Use `placement('inline' | 'menu', ?string $mobile = null)` on any Action to override position.
Omitting the mobile argument, or passing null, uses the desktop value; a subsequent call replaces
both values. For example, `->placement('inline', 'menu')` exposes a secondary header Action on
desktop, and `->placement('menu')` puts a row Action in the menu at either width. Primary header
Actions cannot use menu placement. Invalid values and primary/menu conflicts fail when the final
Action group is validated, regardless of setter order. Renaming View/Edit does not change their
defaults; a generic Action named `view` does not acquire navigation capabilities.

The desktop/mobile choice comes from AppShell. Order within each position and the primary's
header position are preserved. Many inline header/row Actions can exceed the available space;
choose menu placement for those configurations. There is no automatic overflow regrouping,
measurement or extra sticky-column correction. Bulk groups support native wrapping.
Selection hides all search controls; clearing selection restores them with the same applied criteria. View options remain local.

## Table search, sorting and filters

Configure the generic Index entirely in PHP:

```php
use Laraloop\Tables\Columns\{TextColumn, DateColumn};
use Laraloop\Tables\Filters\{SelectFilter, BooleanFilter, DateRangeFilter, Operator};
use Laraloop\Tables\Table;

public function table(): Table
{
    return Table::make()
        ->columns([
            TextColumn::make('title')->label(__('Title'))->sortable(),
            DateColumn::make('published_on')->label(__('Published on'))->sortable(),
        ])
        ->searchable(['title'])
        ->defaultSort('title', 'asc')
        ->filters([
            SelectFilter::make('status')->label(__('Status'))
                ->options(['draft' => __('Draft'), 'published' => __('Published')])
                ->operators([Operator::IS, Operator::IS_NOT, Operator::IS_ONE_OF, Operator::IS_NOT_ONE_OF]),
            BooleanFilter::make('is_featured')->label(__('Featured')),
            DateRangeFilter::make('published_on')->label(__('Published on'))
                ->operators([Operator::BETWEEN, Operator::NOT_BETWEEN, Operator::IS_NULL]),
        ]);
}
```

`searchable()` searches the whole phrase across declared attributes using a grouped OR.
Multiple conditions, including repeated filters, combine with AND. `%` and `_` in search text
are literal characters. Matching case and collation follow the database. Filter keys must be
unique and cannot use the reserved search key `__search`.

`Operator` provides string constants for core operators; custom filters can still accept their own
operator strings. This catalog does not validate or execute application queries.

`operators()` is optional: Select and Boolean expose only `is` by default; DateRange exposes
only `between`. An explicit list exposes exactly those operators and starts with its first one.
Select supports `is`, `is_not`, `is_one_of`, `is_not_one_of`; Boolean supports `is`; DateRange
supports `between`, `not_between`. All three also support explicitly enabled `is_null` and
`is_not_null`. Negations follow SQL NULL semantics and do not include NULL records.
Missing values, empty lists, undeclared options and reversed ranges are errors. `"0"` is a valid
Select choice and Boolean `"0"` becomes false. DATE endpoints are inclusive UTC calendar days;
relative dates and application timestamps are outside this contract.

### Text and number filters

```php
use Laraloop\Tables\Filters\{TextFilter, NumberFilter, Operator};

TextFilter::make('title')->label(__('Title'))
    ->operators([Operator::CONTAINS, Operator::NOT_CONTAINS, Operator::IS,
        Operator::IS_NOT, Operator::STARTS_WITH, Operator::ENDS_WITH,
        Operator::IS_NULL, Operator::IS_NOT_NULL]);
NumberFilter::make('quantity')->label(__('Quantity'))->integer()->min(0)
    ->operators([Operator::IS, Operator::GREATER_THAN_OR_EQUAL,
        Operator::LESS_THAN_OR_EQUAL, Operator::IS_NULL]);
NumberFilter::make('rating')->label(__('Rating'))->min(0)->max(5)->units(__('points'));
```

Without `operators()`, TextFilter exposes **CONTAINS only** and NumberFilter **IS only**.
The first explicitly configured operator is the initial one. TextFilter supports the eight
operators in the example. NumberFilter supports IS, IS_NOT, GREATER_THAN,
GREATER_THAN_OR_EQUAL, LESS_THAN, LESS_THAN_OR_EQUAL, IS_NULL and IS_NOT_NULL.
They work in Index and Related PowerSearch; Quick and column-header controls are not supported.
There is no frontend registration: Astryx owns the native text/integer/float editors.

TextFilter targets one qualified attribute and can coexist with `Table::searchable()`.
Text must satisfy Laravel's `required`/`string` rules; the comparison value is not trimmed.
Partial matches escape `%`, `_` and `!` as literal characters and bind the value; case matching
follows the database collation. IS/IS_NOT use ordinary equality/inequality. Negative comparisons
exclude SQL NULL; explicitly enable IS_NULL/IS_NOT_NULL to match null, without an operand.

NumberFilter accepts finite JSON numbers in `[-9007199254740991, 9007199254740991]`.
Numeric strings and booleans are rejected. `integer()` requires an integral value without
rounding; `integer(false)` restores decimal input. `min()` and `max()` are inclusive limits
on the **operand**, not implicit constraints on the dataset. Non-finite or inverted limits,
and integer ranges containing no integer, are configuration errors at serialization/validation,
independent of setter order. Passing null removes a limit or `units()`. Units only label the
control; they do not convert values or change SQL. There is no step or numeric BETWEEN API.
Use two enabled comparisons on the same attribute for an interval; conditions combine with AND.
This is ordinary numeric filtering, not arbitrary-precision decimal arithmetic.

PowerSearch receives `minValue`, `maxValue` and `units` only when configured. The server
validates the numeric domain and constraints independently. A finite number outside a constraint
keeps its editable token and server error without querying records; malformed native values
use the existing Reset criteria flow. The native NumberInput commits its draft on blur or Enter.

`defaultSort(attribute, direction)` accepts a trusted PHP attribute, including a hidden one.
Quick filters are opt-in on existing definitions with `->quickFilter()`. Their fixed operator
is the final `defaultOperator`, normally the first configured operator. Native `enum`, `enum_list` and custom values with a non-empty `renderer` string and a `props`
array are supported; unsupported opt-ins fail during final serialization, independent of setter order. Boolean and Trashed use their existing native enum values.

```php
SelectFilter::make('status')->options(['draft' => __('Draft'), 'published' => __('Published')])
    ->operators([Operator::IS_ONE_OF, Operator::IS_NOT_ONE_OF])->quickFilter();
BooleanFilter::make('is_featured')->quickFilter();
```

Selector/MultiSelector and PowerSearch represent the same applied conditions. The quick control
is active only for one representable condition with the fixed operator; duplicates and other
operators remain advanced and contribute to its indicator. Changing/clearing a quick control
replaces/removes all conditions for that field, leaving the others intact. Simple search commits
on Enter or clear, never per keystroke. OverflowList holds controls that do not fit. Existing URL
criteria, server validation, sorting, pagination and selection rules are unchanged.

Only `sortable()` columns accept browser sort parameters. The final order replaces previous
query orders and appends the primary key ascending as a tie breaker, unless it is already the
primary order. Without a default, ordering uses the primary key ascending. Pagination runs in SQL
after validation and all criteria.

`Table::pagination(default: 25, options: [10, 25, 50, 100])` configures the default and available
page sizes; omitting it uses these values. Options must be a non-empty list of distinct positive
integers, containing the positive default. Their order is preserved. Invalid definitions throw
`InvalidArgumentException`. The optional URL parameter `per_page` must be one of those values;
invalid input produces criteria feedback without reading the list. The footer shows a native
page-size menu above its trigger, numeric pages on desktop and range/total below 768px. The
selector remains available for empty results and single-page lists. Changing size starts at page 1
and preserves criteria and selection. The explicit choice survives other visits, history and
ordinary Action returns; Reset criteria removes it. It is never stored in localStorage and never
limits the complete set processed by a bulk Action.

`applyUsing(Closure)` replaces a filter's SQL behavior while retaining its description and
Laravel validation. It receives the scoped Eloquent builder, normalized value and operator.
For example, `BooleanFilter::make('has_comments')->applyUsing(fn ($query, bool $value) =>
$value ? $query->whereHas('comments') : $query->whereDoesntHave('comments'))` does not require a
`has_comments` column. Callbacks add clauses to the supplied builder; do not replace it, execute
it or paginate. Laraloop nests their clauses so an OR does not escape preceding scope constraints.

PowerSearch owns drafts, popovers, Apply/Cancel and tokens. Confirmed changes use Inertia GETs:
`filters` is the JSON native condition list, `sort=title` / `sort=-title` selects direction, and
`page` selects a positive page. Filter/sort changes return to page 1; pagination keeps criteria.
Back/Forward restores Inertia props; reload requests the current URL again. Invalid criteria
return an HTTP 200 Index with native errors and no list query/count. Editable conditions stay
available; structurally unreadable input offers an explicit reset. List filters never govern
Detail/Edit access: common scope and policies still do.

Action preparation and execution reject invalid targets/origins. Index error `source`
distinguishes `filters` (including search), `sort`, `page` and `per_page`; only filter errors mark
PowerSearch. Unknown query parameters, including legacy `selection`, do not change the dataset.
Native EmptyState presents Reset criteria for invalid input or Clear filters for an editable
empty search. A list without filters has distinct empty text and no filter-removal prompt.
Empty tables render EmptyState within the available content width, retaining the page-size selector.

For a custom renderer, subclass a Filter and override protected `valueDefinition(string $operator)`
to return `['type' => 'custom', 'renderer' => 'app:my-filter', 'props' => [...]]` for selected operators.
The host registers `powerSearch: { component, getString }` and/or `quick: Component` through
`configure({ registerFilter })`; at least one capability is required. Missing requested capabilities
and duplicate registrations produce explicit errors. A PowerSearch-only extension remains valid
without `quickFilter()`.
`FilterRendererProps<TValue = string, TProps = Record<string, unknown>>` exposes nullable `value`,
`onChange`, optional `isDisabled`, `placeholder` and PHP configuration in `props`.
`FilterRegistration<TValue, TProps>` types both capabilities. Custom values remain opaque JSON
strings on the client; the backend decodes them before inherited validation and normalization.
`getString(value, props)` supplies the PowerSearch token summary; its native Editor bridge retains
Apply/Cancel. Quick applies immediately, and `onChange(null)` removes only that field's conditions.
The bootstrap registers core `enum`/`enum_list` Quick controls; native PowerSearch controls remain
with Astryx. Boolean and Trashed reuse `enum`. Filter renderers do not use Form Field contracts.

See the [segmented PHP filter](../../../apps/playground/app/Laraloop/Filters/SegmentedSelectFilter.php),
[shared React control](../../../apps/playground/resources/js/extensions/SegmentedSelectFilter.tsx) and
[Quick wrapper](../../../apps/playground/resources/js/extensions/SegmentedSelectQuickFilter.tsx).
The wrapper adds a native clear button using `clearLabel` translated by PHP. PowerSearch keeps
its own Cancel and token removal: Astryx 0.7.5 does not forward null from its custom Editor.
No renderer is loaded from a browser-supplied module name; registrations belong to each app runtime.
Inline/popover column-header filters are not implemented.
