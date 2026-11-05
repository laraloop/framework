# Dashboard and widgets

[Package guide](../README.md)

## Dashboard and widgets

A Panel can implement `dashboard(): ?Laraloop\Dashboards\Dashboard`; the default is `null`.
The optional page is available at `/{panel}/dashboard` and appears first in navigation.
`dashboard` is reserved as a Resource slug only for Panels that enable it. The Panel's
`homeUrl()` remains unchanged unless the host overrides it explicitly.

```php
use App\Models\Post;
use Laraloop\Dashboards\Dashboard;
use Laraloop\Layouts\Grid;
use Laraloop\Widgets\{Counter, CounterResult, Goal, WidgetContext};

public function dashboard(): ?Dashboard
{
    $mine = fn (WidgetContext $context) => Post::query()
        ->where('user_id', $context->request->user()->getAuthIdentifier());

    return Dashboard::make()->schema([
        Grid::make()->columns(['minWidth' => 280, 'max' => 3])->schema([
            Counter::make('my-posts')->label(__('My posts'))
                ->count($mine)->periods([14, 30, 90], default: 30)
                ->compare(higherIsBetter: true)->sparkline(),
            Goal::make('quantity')->label(__('Quantity goal'))
                ->sum($mine, 'quantity')->target(100)->periods([14, 30]),
            Counter::make('custom')->label(__('Custom result'))
                ->data(fn (WidgetContext $context) => CounterResult::make(12)
                    ->compareTo(10)->sparkline([2, null, 4, 12])),
        ]),
    ]);
}
```

Widget names contain letters, digits, hyphens or underscores and are unique across the
whole Dashboard. Only Widget and nested Grid nodes belong in this schema. An empty schema
is valid. `label()`, `description()` and `authorize('ability')` are shared by all Widgets.
The Panel guard/access middleware and the additional Widget Gate run before any data,
query, target or formatter callback. Denied Widgets and empty Grid branches are omitted;
a direct denied read returns 403, an unknown Widget 404.

Counter and Goal accept `value(number|Closure)`, `count(builder|Closure, column: '*',
dateColumn: 'created_at')`, or `sum/avg/min/max(builder|Closure, column, dateColumn)`.
Numeric strings are normalized using NumberValue; zero is a value, null is absence, and
non-finite or invalid values fail. The last source setter wins. `formatUsing(fn ($number,
WidgetContext $context): string => ...)` formats non-null values and Goal targets; defaults
follow the effective Panel locale. Counter `appearance()` accepts `standard`, `compact`,
or `value-first`. Goal requires `target(number|Closure)`, unless `data()` returns a complete
`GoalResult::make($value, $target)`; combining both is an error.

For reuse, extend Counter or Goal and configure defaults in `protected setUp(): void`.
Each `make('unique-name')` creates an independent instance; fluent setters override defaults.
For a custom calculation use `data()` returning CounterResult or GoalResult. Automatic
`compare()`/`sparkline()` require an aggregate plus configured periods; they cannot infer
history from `value()` or `data()`. `CounterResult::compareTo()` and `sparkline()` provide
those values explicitly for custom results. A previous zero leaves the percentage absent;
Goal 120/100 remains 120%, with only the native progress fill clamped.

Periods are a non-empty list of distinct positive integers, with the first option as default
unless explicitly selected. One period shows context without a menu. Each Widget changes
its period through its own JSON GET; errors retain the confirmed data and period. There is
no persistence, polling or dashboard-wide period state.

**Time and query convention:** one immutable `now` per request in `app.timezone`; N calendar
days include today up to `now`, exclusively. The preceding N days end at the current start.
`WidgetContext` exposes request, Panel, now and nullable WidgetPeriod; the latter exposes
days, start/end, previousStart/previousEnd and timezone. Midnight bounds use date strings,
including for DATE columns. Datetime storage must follow the application's/connection's
calendar convention (normally UTC). No automatic UTC-storage/local-calendar conversion is
performed; use `data()` when storage conventions differ.

Helpers resolve lazy builders once and read copies with scopes, joins and host conditions
preserved. Group OR conditions yourself. Grouping, having, unions, distinct, limit and offset
are rejected, including when added by scopes; use `data()` for these sources. Columns must
be real columns, optionally qualified, rather than select aliases. A full Counter uses at
most three aggregate reads, with one grouped query for the daily series. Missing days use
zero for count/sum and null for avg/min/max; averages use all records, not averages of days.
SQLite is qualified. Daily SQL expressions are provided for MySQL/MariaDB/PostgreSQL and
SQL Server, but those drivers have not been integration-tested in this delivery.

For a new UI family, extend Widget, implement `type()` and protected `resolveData(WidgetContext):
array`, and register its renderer as described in the [frontend guide](../frontend/README.md#widgets).
See the [DashboardPanel](../../../apps/playground/app/Laraloop/Panels/Demo/DashboardPanel.php) and
[local Widgets](../../../apps/playground/app/Laraloop/Widgets/) for runnable examples.

### Partition, Chart and TableWidget

The built-in catalog also includes `Partition`, `Chart` and `TableWidget`, under
`Laraloop\Widgets`. They use the same Grid placement, `setUp()` reuse, Gate, periods and local
reload path as Counter/Goal. No additional Panel routes or frontend host setup are required.

```php
use Laraloop\Widgets\{Partition, Chart, ChartSeries, TableWidget, WidgetContext};
use Laraloop\Tables\Table;
use Laraloop\Tables\Columns\{TextColumn, NumberColumn};

$mine = fn (WidgetContext $context) => Post::query()
    ->where('user_id', $context->request->user()->getAuthIdentifier());

Partition::make('status')->label(__('Posts by status'))
    ->count($mine)->groupBy('status')
    ->labels(['draft' => __('Draft'), 'published' => __('Published')])
    ->colors(['draft' => 'orange', 'published' => 'blue'])
    ->appearance('donut')->legendValues('both')
    ->periods([14, 30, 90], default: 30);

Chart::make('daily-posts')->label(__('Daily posts'))->periods([14, 30, 90])
    ->series([
        ChartSeries::make('current')->label(__('Current'))->count($mine),
        ChartSeries::make('previous')->label(__('Previous'))
            ->count($mine)->previousPeriod(),
    ]);

TableWidget::make('top-posts')->label(__('Top posts'))
    ->query(fn (WidgetContext $context) => $mine($context)
        ->orderByDesc('quantity')->orderBy('id')->limit(5))
    ->table(Table::make()->columns([
        TextColumn::make('title')->label(__('Title')),
        NumberColumn::make('quantity')->label(__('Quantity')),
    ]))
    ->periods([14, 30, 90], default: 30)
    ->link(__('View all posts'), fn (WidgetContext $context) =>
        url($context->panel->path().'/posts'));
```

Partition and ChartSeries expose `count/sum/avg/min/max` and `formatUsing()` with the same
arguments and aggregate-query restrictions described above. One grouped read resolves a
Partition; one read resolves each Chart series, never one read per day. Host scopes and the
original builders are preserved. They do not expose the scalar `value()` setter.

Partition requires `groupBy()` for aggregate sources. Appearance is `bar` (default) or `donut`;
legend values are `percentage` (default), `value` or `both`. Quantities must be finite and
nonnegative: null is absent, zero is valid, and a zero total shows the native empty state.
Percentages are computed on the server from the total, displayed with at most one decimal,
and not redistributed to force a rounded sum of 100%. Formatted value text never controls
geometry. Group identities stay separate from labels; null, an empty key and the string
`null` are distinct. Automatic groups sort by normalized key, with null last. Labels/colors
maps replace previous maps; unmatched keys retain defaults. Colors are `blue`, `teal`,
`green`, `orange`, `red`, `neutral`; defaults are stable by identity, not position.

Chart appearance is `line` (default), `area` or `bar`. `series()` requires distinct names and
preserves their declaration order. Without `groupBy()`, periods are required and the axis is
daily. With `groupBy()`, the server aligns the union of category keys. Missing automatic
count/sum values are zero; avg/min/max values are null. Zero and negative values are plotted;
null remains a gap. `previousPeriod()` requires periods: daily values align by position while
tooltips retain the actual dates; categories align by key. All series share one numeric axis,
so choose comparable units. PHP formats values, categories and actual dates; only generated
Y-axis ticks use the browser's native locale. Recharts owns keyboard and touch interaction.

For complete results, `Partition::data()` returns `PartitionResult::make($groups)` and
`Chart::data()` returns `ChartResult::make($categories, $series)`:

```php
PartitionResult::make([
    ['key' => 'draft', 'value' => 3, 'label' => __('Draft'), 'color' => 'orange'],
    ['key' => 'published', 'value' => 1, 'label' => __('Published')],
]);

ChartResult::make(
    [['key' => 'a', 'label' => __('First')], ['key' => 'b', 'label' => __('Second')]],
    [['key' => 'revenue', 'label' => __('Revenue'), 'color' => 'teal', 'points' => [
        ['key' => 'a', 'value' => 12.5, 'text' => '$12.50', 'label' => __('Actual date')],
        ['key' => 'b', 'value' => null],
    ]]],
);
```

Import these result classes from `Laraloop\Widgets`. Custom results retain their declared
order; duplicate keys and points referencing unknown categories fail. Missing custom Chart
points are null. Optional series `previousPeriod`/`periodLabel` and point `label` supply explicit
comparison context. `data()` and the automatic source setter replace each other; no replaced
query is executed. Chart `labels()` may override axis labels, but not the actual point dates.
Partition maps and its formatter also apply to custom results. ChartSeries has no separate
`data()`, authorization, period or endpoint.

TableWidget requires an Eloquent query and a Table definition. It reuses built-in and registered
Column cells without a Resource. The query owns ordering and limit, and retains eager loading,
`withCount`, selected attributes and explicit scope removals. Its optional period filters
`dateColumn` (default `created_at`) before the query limit; this filters records, not historical
changes to a cumulative quantity. There is no pagination count, selection, row navigation,
Action, sorting control or visibility preference. Search, filters, Action groups, `rowAction`
and `defaultSort` are rejected. Pagination settings and Column `sortable` flags have no effect.
The optional header link receives WidgetContext after authorization and remains available when
empty. Table uses compact native cells and scrolls horizontally inside its Card on narrow screens.
