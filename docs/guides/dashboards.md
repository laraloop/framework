# Dashboards

A Dashboard gives a Panel a landing page of Widgets. It is optional: a Panel without `dashboard()` has no Dashboard route or navigation item.

## Add a Dashboard

Add these imports and method to your `AdminPanel`. The example uses the Post model and its `created_at` timestamps from [Quick Start](quick-start.md):

```php
use App\Models\Post;
use Laraloop\Dashboards\Dashboard;
use Laraloop\Layouts\Grid;
use Laraloop\Widgets\Counter;
use Laraloop\Widgets\WidgetContext;

public function dashboard(): ?Dashboard
{
    return Dashboard::make()->schema([
        Grid::make()->columns(['minWidth' => 280, 'max' => 3])->schema([
            Counter::make('posts')->label('Posts')
                ->count(fn (WidgetContext $context) => Post::query())
                ->periods([14, 30, 90], default: 30)
                ->compare(higherIsBetter: true)
                ->sparkline(),
        ]),
    ]);
}
```

This adds `/admin/dashboard` for a Panel with the `admin` path and places Dashboard first in navigation. Override `homeUrl()` to point there if it should be the Panel's landing page; enabling a Dashboard does not change that method automatically. The `dashboard` Resource slug is reserved only for Panels enabling this page.

## Layout and access

A Dashboard schema accepts Widgets and nested `Laraloop\Layouts\Grid` containers. Widget names use letters, digits, hyphens and underscores and must be unique across the whole Dashboard. An empty schema is valid.

Each Widget supports `label()`, `description()` and `authorize('ability')`. Panel access and the optional Widget Gate run before data, query, target and formatter callbacks. Denied Widgets and empty Grid branches are omitted. A direct denied read returns 403; an unknown Widget returns 404.

Widget queries are application queries, independent of Resource policies and Resource query callbacks. Scope them explicitly. For a Post model with a `user_id` column, a query factory can use `$context->request->user()->getAuthIdentifier()` to restrict metrics to the signed-in user. Do not infer row-level visibility from the presence of a Resource elsewhere in the Panel.

## Periods and refresh

`periods([14, 30, 90], default: 30)` offers distinct positive day counts. The first option is the default if none is specified. One option shows period context without a menu. Each Widget refreshes independently when its period changes. Errors retain the last confirmed data and period; there is no Dashboard-wide period, polling or persistence.

A request uses one immutable `now` in `app.timezone`. N calendar days include today up to `now`, exclusively. The previous period ends at the current period's start. `WidgetContext` exposes request, Panel, now and an optional period with current and previous bounds.

Automatic helpers assume the database's datetime calendar convention matches the application's convention, normally UTC. They do not automatically convert UTC storage into a different local calendar. Use a custom `data()` calculation when your storage needs different boundaries.

Continue with [Widgets](widgets.md) for Counter, Goal, Partition, Chart and TableWidget, including their query and result contracts.
