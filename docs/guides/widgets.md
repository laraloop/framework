# Widgets

Widgets present dashboard measurements and small datasets. Place them in [Dashboard::schema()](dashboards.md#add-a-dashboard), directly or inside Grid. Import built-ins and result objects from `Laraloop\Widgets`.

## Counter

For Posts with timestamps, an aggregate Counter can show a count, comparison and daily series:

```php
use App\Models\Post;
use Laraloop\Widgets\Counter;
use Laraloop\Widgets\WidgetContext;

Counter::make('posts')->label('Posts')
    ->count(fn (WidgetContext $context) => Post::query())
    ->periods([14, 30], default: 30)
    ->compare(higherIsBetter: true)
    ->sparkline()
    ->appearance('value-first');
```

`appearance()` accepts `standard`, `compact` and `value-first`. `count()` defaults to column `*` and date column `created_at`. Other aggregate setters are `sum()`, `avg()`, `min()` and `max()`, taking the query and value column, plus an optional date column.

For a current scalar use `value(12)` or a callback receiving WidgetContext. Automatic comparison and sparkline require an aggregate source and periods; they cannot infer history from a scalar.

## Goal

A Goal adds a target to a scalar or aggregate value:

```php
use App\Models\Post;
use Laraloop\Widgets\Goal;
use Laraloop\Widgets\WidgetContext;

Goal::make('publication-goal')->label('Publication goal')
    ->count(fn (WidgetContext $context) => Post::query())
    ->target(100)
    ->periods([30]);
```

`target()` accepts a number or context callback. Values above the target remain visible as such: 120 against 100 is 120%, while only the progress fill is clamped.

Counter and Goal accept finite numeric values; numeric strings are normalized, zero is a value and null means absence. `formatUsing(fn ($value, WidgetContext $context): string => ...)` formats non-null values and Goal targets. Defaults follow the effective Panel locale. The last source setter wins.

## Partition

For Posts with a `status` string column, Partition groups a metric into categories:

```php
use App\Models\Post;
use Laraloop\Widgets\Partition;
use Laraloop\Widgets\WidgetContext;

Partition::make('post-status')->label('Posts by status')
    ->count(fn (WidgetContext $context) => Post::query())
    ->groupBy('status')
    ->labels(['draft' => 'Draft', 'published' => 'Published'])
    ->colors(['draft' => 'orange', 'published' => 'blue'])
    ->appearance('donut')
    ->legendValues('both');
```

Aggregate sources require `groupBy()`. Appearance is `bar` by default or `donut`; legend values are `percentage` by default, `value` or `both`. Quantities must be finite and nonnegative. Zero is valid; a zero total produces an empty state. Percentages are calculated from raw values, independent of formatting.

Colors are `blue`, `teal`, `green`, `orange`, `red` or `neutral`. Unmapped groups keep stable defaults. Identity is separate from labels: null, an empty key and the string `null` are distinct groups. Automatic groups sort by normalized key with null last.

## Chart and ChartSeries

Use ChartSeries to declare comparable metrics on one Chart:

```php
use App\Models\Post;
use Laraloop\Widgets\Chart;
use Laraloop\Widgets\ChartSeries;
use Laraloop\Widgets\WidgetContext;

Chart::make('daily-posts')->label('Daily posts')->periods([14, 30])
    ->series([
        ChartSeries::make('current')->label('Current')
            ->count(fn (WidgetContext $context) => Post::query()),
        ChartSeries::make('previous')->label('Previous')
            ->count(fn (WidgetContext $context) => Post::query())
            ->previousPeriod(),
    ]);
```

Appearance is `line`, `area` or `bar`. Without `groupBy()`, the axis is daily and periods are required. With grouping, category keys are aligned across series. Series names must be distinct; declaration order is preserved. All series share one numeric axis, so use comparable units.

Automatic count/sum gaps become zero; avg/min/max gaps remain null. Negative values are plotted and null is a gap. `previousPeriod()` needs periods; daily comparisons align by position while tooltips retain actual dates. ChartSeries has no separate authorization, period selector or endpoint.

## Custom results

Use `data()` for calculations that do not fit an automatic aggregate. For a Counter:

```php
use Laraloop\Widgets\Counter;
use Laraloop\Widgets\CounterResult;
use Laraloop\Widgets\WidgetContext;

Counter::make('editorial-score')->label('Editorial score')
    ->data(fn (WidgetContext $context) => CounterResult::make(12)
        ->compareTo(10)->sparkline([2, null, 4, 12]));
```

`GoalResult::make($value, $target)` supplies both values to a Goal's `data()` callback; do not combine it with a separate `target()`. A previous Counter value of zero leaves the percentage change absent.

Partition and Chart have their own result objects. These complete definitions illustrate their data shape with fixed sample measurements:

```php
use Laraloop\Widgets\Chart;
use Laraloop\Widgets\ChartResult;
use Laraloop\Widgets\Partition;
use Laraloop\Widgets\PartitionResult;
use Laraloop\Widgets\WidgetContext;

Partition::make('sample-status')->data(fn (WidgetContext $context) =>
    PartitionResult::make([
        ['key' => 'draft', 'value' => 3, 'label' => 'Draft', 'color' => 'orange'],
        ['key' => 'published', 'value' => 1, 'label' => 'Published'],
    ]));

Chart::make('sample-activity')->data(fn (WidgetContext $context) =>
    ChartResult::make(
        [['key' => 'a', 'label' => 'First'], ['key' => 'b', 'label' => 'Second']],
        [['key' => 'posts', 'label' => 'Posts', 'points' => [
            ['key' => 'a', 'value' => 12],
            ['key' => 'b', 'value' => null],
        ]]],
    ));
```

Custom results retain their declared order. Duplicate keys and points referencing unknown categories fail. Missing custom Chart points are null. Partition maps and formatting still apply. `data()` replaces an automatic source and vice versa; the replaced query is not executed.

## TableWidget

A TableWidget renders a small read-only query without a Resource. For Posts with title and timestamps:

```php
use App\Models\Post;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Table;
use Laraloop\Widgets\TableWidget;
use Laraloop\Widgets\WidgetContext;

TableWidget::make('recent-posts')->label('Recent posts')
    ->query(fn (WidgetContext $context) => Post::query()
        ->orderByDesc('created_at')->orderBy('id')->limit(5))
    ->table(Table::make()->columns([
        TextColumn::make('title')->label('Title'),
    ]))
    ->link('View all posts', fn (WidgetContext $context) =>
        url($context->panel->path().'/posts'));
```

The query owns ordering and limit. Optional periods constrain the `query()` date column, defaulting to `created_at`, before applying its limit. They filter records rather than historical changes to a cumulative value.

There is no selection, row navigation, Actions, pagination count or interactive sorting. Table search, Filters, Action groups, `rowAction()` and `defaultSort()` are rejected; pagination settings and Column sortable flags have no effect. Relation and protected storage Columns require a Resource context and are not supported here. Ordinary built-in and registered Column renderers are reused.

## Query boundaries and reuse

Automatic helpers preserve scopes, joins and grouped host conditions on copies of the supplied builder. Use real columns, optionally qualified. Queries with grouping, having, unions, distinct, limit or offset are rejected by aggregate helpers, including when scopes add them; use `data()` instead. Group your OR conditions explicitly.

SQLite is the integration-tested aggregate path. Daily expressions also exist for MySQL/MariaDB, PostgreSQL and SQL Server, but those drivers need validation in the host environment. See [Dashboards](dashboards.md#periods-and-refresh) for calendar boundaries.

For reusable defaults, extend a built-in Widget and implement `protected function setUp(): void`. Each `make('name')` creates an independent definition. A new UI family extends Widget, implements `type()` and `resolveData(WidgetContext): array`, and registers a public [Widget renderer](extensions.md#other-renderer-registries).
