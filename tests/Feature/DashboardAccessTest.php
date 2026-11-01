<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Support\Facades\Gate;
use Laraloop\Dashboards\Dashboard;
use Laraloop\Layouts\Grid;
use Laraloop\Tables\Table;
use Laraloop\Tests\DashboardTestCase;
use Laraloop\Tests\Fixtures\DashboardPanel;
use Laraloop\Widgets\Chart;
use Laraloop\Widgets\ChartSeries;
use Laraloop\Widgets\Counter;
use Laraloop\Widgets\Goal;
use Laraloop\Widgets\Partition;
use Laraloop\Widgets\TableWidget;

class DashboardAccessTest extends DashboardTestCase
{
    public function test_panel_guard_and_widget_gate_precede_every_calculation_and_period_validation(): void
    {
        $never = fn () => throw new \LogicException('Denied metric executed');
        DashboardPanel::$definition = Dashboard::make()->schema([
            Grid::make()->schema([Counter::make('query')->count($never)->periods([14])->authorize('metrics'), Counter::make('value')->value($never)->authorize('metrics')]),
            Partition::make('partition')->count($never)->groupBy('status')->formatUsing($never)->authorize('metrics'),
            Chart::make('chart')->data($never)->authorize('metrics'),
            Chart::make('series')->periods([14])->series([ChartSeries::make('one')->count($never)->formatUsing($never)])->authorize('metrics'),
            TableWidget::make('table')->query($never)->table(Table::make())->link('All', $never)->authorize('metrics'),
            Goal::make('target')->value(1)->target($never)->authorize('metrics'), Counter::make('data')->data($never)->authorize('metrics'), Counter::make('format')->value(1)->formatUsing($never)->authorize('metrics'),
        ]);
        $this->get('/metrics/dashboard')->assertRedirect('/metrics/login');
        $this->getJson('/metrics/dashboard/widgets/query')->assertUnauthorized();
        $member = $this->member();
        $member->panel = false;
        $this->actingAs($member, 'panel')->get('/metrics/dashboard')->assertForbidden();
        $this->getJson('/metrics/dashboard/widgets/query')->assertForbidden();
        $member->panel = true;
        Gate::define('metrics', fn ($user) => $user->id === 999);
        $this->actingAs($this->user(['id' => 999]), 'web');
        $this->page('/metrics/dashboard')->assertOk()->assertJsonPath('props.dashboard.schema', []);
        foreach (['query', 'value', 'target', 'data', 'format', 'partition', 'chart', 'series', 'table'] as $key) {
            $this->getJson('/metrics/dashboard/widgets/'.$key.'?period[]=invalid')->assertForbidden();
        }
        DashboardPanel::$definition = Dashboard::make()->schema([Counter::make('allowed')->value(7)->authorize('metrics')]);
        Gate::define('metrics', fn ($user) => $user->id === $member->id);
        $this->getJson('/metrics/dashboard/widgets/allowed')->assertOk()->assertJsonPath('data.value', 7);
        $this->getJson('/auth/dashboard/widgets/allowed')->assertNotFound();
    }
}
