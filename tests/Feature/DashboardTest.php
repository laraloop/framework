<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Support\Facades\Lang;
use Laraloop\Dashboards\Dashboard;
use Laraloop\Http\AuthorizePanel;
use Laraloop\Layouts\Grid;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Table;
use Laraloop\Tests\DashboardTestCase;
use Laraloop\Tests\Fixtures\DashboardPanel;
use Laraloop\Tests\Fixtures\Post;
use Laraloop\Tests\Fixtures\PostResource;
use Laraloop\Tests\Fixtures\TestPanel;
use Laraloop\Widgets\Chart;
use Laraloop\Widgets\ChartSeries;
use Laraloop\Widgets\Counter;
use Laraloop\Widgets\Goal;
use Laraloop\Widgets\Partition;
use Laraloop\Widgets\TableWidget;
use Laraloop\Widgets\WidgetContext;

class DashboardTest extends DashboardTestCase
{
    public function test_page_and_single_widget_share_scoped_data_and_navigation(): void
    {
        $this->record(['user_id' => 1, 'quantity' => 8]);
        $this->record(['user_id' => 2, 'quantity' => 100]);
        $calls = 0;
        $times = [];
        DashboardPanel::$definition = Dashboard::make()->schema([Grid::make()->columns(['minWidth' => 280, 'max' => 3])->schema([
            Counter::make('mine')->sum(fn (WidgetContext $c) => Post::query()->where('user_id', $c->request->user()->id), 'quantity')->periods([14, 30]),
            Goal::make('goal')->value(function (WidgetContext $c) use (&$calls, &$times) {
                $calls++;
                $times[] = $c->now;

                return 120;
            })->target(function (WidgetContext $c) use (&$times) {
                $times[] = $c->now;

                return 100;
            }),
        ])]);
        $this->actingAs($this->member(), 'panel');
        $page = $this->page('/metrics/dashboard')->assertOk()->assertJsonPath('component', 'Dashboard')->assertJsonMissingPath('props.resource')
            ->assertJsonPath('props.panel.activeNavigationKey', 'laraloop:page:dashboard')->assertJsonPath('props.panel.navigation.0.url', '/metrics/dashboard')
            ->assertJsonPath('props.dashboard.schema.0.schema.0.widget.data.value', 8)->assertJsonPath('props.dashboard.schema.0.schema.1.widget.data.percentage', 120);
        $this->assertSame($times[0], $times[1]);
        $this->assertSame(1, $calls);
        $this->getJson('/metrics/dashboard/widgets/mine?period=30&column=id&query=other')->assertOk()->assertJsonPath('periods.selected', 30)->assertJsonPath('data.value', 8);
        $this->assertSame(1, $calls);
        $this->getJson('/metrics/dashboard/widgets/mine')->assertOk()->assertJsonPath('periods.selected', 14);
        foreach (['period=0', 'period=90', 'period[]=14', 'period=', 'period=14.5'] as $query) {
            $this->getJson('/metrics/dashboard/widgets/mine?'.$query)->assertUnprocessable()->assertJsonValidationErrors('period');
        }
        $this->getJson('/metrics/dashboard/widgets/goal?period=14')->assertUnprocessable();
        $this->getJson('/metrics/dashboard/widgets/missing')->assertNotFound();
        $this->getJson('/metrics/dashboard/widgets/mine', ['X-Locale' => 'it'])->assertOk()->assertJsonPath('periodLabel', 'Ultimi 14 giorni');
        Lang::addLines(['messages.widget_period' => 'Window :days'], 'en', 'laraloop');
        $this->getJson('/metrics/dashboard/widgets/mine')->assertJsonPath('periodLabel', 'Window 14');
        $this->page('/metrics/account/profile')->assertOk()->assertJsonPath('props.panel.activeNavigationKey', null);
        $this->actingAs($this->user(), 'web')->page('/admin/posts')->assertOk()->assertJsonPath('props.panel.activeNavigationKey', PostResource::make()->key());
    }

    public function test_optional_routes_collisions_empty_schema_and_route_cache(): void
    {
        $this->assertNull(TestPanel::make()->dashboard());
        $this->get('/admin/dashboard')->assertNotFound();
        $routes = app('router')->getRoutes();
        foreach (['show', 'widgets.show'] as $operation) {
            $route = $routes->getByName('laraloop.tests:dashboard.dashboard.'.$operation);
            $this->assertContains(AuthorizePanel::class, $route->middleware());
            $route->prepareForSerialization();
            $this->assertSame($route->defaults, unserialize(serialize($route))->defaults);
        }
        $this->actingAs($this->member(), 'panel')->page('/metrics/dashboard')->assertOk()->assertJsonPath('props.dashboard.schema', []);
        DashboardPanel::$definition = null;
        $this->get('/metrics/dashboard')->assertNotFound();
        $this->getJson('/metrics/dashboard/widgets/x')->assertNotFound();
        $panel = new class extends TestPanel
        {
            public function resources(): array
            {
                return [PostResource::make()->routeSlug('dashboard')];
            }
        };
        (new PanelRegistry)->register($panel);
        DashboardPanel::$definition = Dashboard::make();
        $this->expectException(\InvalidArgumentException::class);
        (new PanelRegistry)->register(new class extends DashboardPanel
        {
            public function resources(): array
            {
                return [PostResource::make()->routeSlug('dashboard')];
            }
        });
    }

    public function test_catalog_widgets_share_scoping_and_reload_only_the_requested_instance(): void
    {
        $this->record(['user_id' => 1, 'quantity' => 8, 'created_at' => now()->subDays(2)]);
        $this->record(['user_id' => 2, 'quantity' => 999, 'created_at' => now()->subDays(2)]);
        $calls = ['partition' => 0, 'chart' => 0, 'table' => 0, 'link' => 0];
        $source = function (string $key) use (&$calls) {
            return function (WidgetContext $c) use ($key, &$calls) {
                $calls[$key]++;

                return Post::query()->where('user_id', $c->request->user()->id);
            };
        };
        DashboardPanel::$definition = Dashboard::make()->schema([
            Partition::make('partition')->sum($source('partition'), 'quantity')->groupBy('status')->periods([14, 30]),
            Chart::make('chart')->groupBy('status')->periods([14, 30])->series([ChartSeries::make('sum')->sum($source('chart'), 'quantity')]),
            TableWidget::make('table')->query($source('table'))->table(Table::make()->columns([TextColumn::make('title')]))->periods([14, 30])->link('All', function () use (&$calls) {
                $calls['link']++;

                return '/metrics/posts';
            }),
        ]);
        $this->actingAs($this->member(), 'panel')->page('/metrics/dashboard')->assertOk()
            ->assertJsonPath('props.dashboard.schema.0.widget.data.groups.0.value', 8)
            ->assertJsonPath('props.dashboard.schema.1.widget.data.series.0.points.0.value', 8)
            ->assertJsonCount(1, 'props.dashboard.schema.2.widget.data.rows');
        $this->assertSame(['partition' => 1, 'chart' => 1, 'table' => 1, 'link' => 1], $calls);
        foreach (['partition', 'chart', 'table'] as $key) {
            $this->getJson('/metrics/dashboard/widgets/'.$key.'?period[]=30')->assertUnprocessable();
        }
        $this->getJson('/metrics/dashboard/widgets/chart?period=30')->assertOk()->assertJsonPath('periods.selected', 30)->assertJsonPath('data.series.0.points.0.value', 8);
        $this->assertSame(['partition' => 1, 'chart' => 2, 'table' => 1, 'link' => 1], $calls);
        $this->getJson('/metrics/dashboard/widgets/table?period=30')->assertOk()->assertJsonPath('data.link.url', '/metrics/posts');
        $this->assertSame(['partition' => 1, 'chart' => 2, 'table' => 2, 'link' => 2], $calls);
    }
}
