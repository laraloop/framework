<?php

declare(strict_types=1);

namespace App\Laraloop\Panels\Demo;

use App\Laraloop\Columns\PostStatusColumn;
use App\Laraloop\PlaygroundPanels;
use App\Laraloop\Widgets\MyPosts;
use App\Laraloop\Widgets\PostsByStatus;
use App\Laraloop\Widgets\PublishingSummary;
use App\Models\Post;
use Laraloop\Accounts\Account;
use Laraloop\Dashboards\Dashboard;
use Laraloop\Layouts\Grid;
use Laraloop\Tables\Columns\DateColumn;
use Laraloop\Tables\Columns\NumberColumn;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Table;
use Laraloop\Widgets\Chart;
use Laraloop\Widgets\ChartSeries;
use Laraloop\Widgets\Counter;
use Laraloop\Widgets\CounterResult;
use Laraloop\Widgets\Goal;
use Laraloop\Widgets\TableWidget;
use Laraloop\Widgets\Widget;
use Laraloop\Widgets\WidgetContext;

class DashboardPanel extends AuthenticationPanel
{
    protected static string $key = 'app:panel:dashboard';

    protected static string $path = 'dashboard-demo';

    protected static bool $passwordReset = false;

    public function switchablePanels(): array
    {
        return PlaygroundPanels::demos();
    }

    public function icon(): ?string
    {
        return null;
    }

    public function label(): string
    {
        return __('dashboard.panel');
    }

    public function homeUrl(): string
    {
        return url('/'.$this->path().'/dashboard');
    }

    public function account(): ?Account
    {
        return Account::make();
    }

    public function dashboard(): ?Dashboard
    {
        $mine = fn (WidgetContext $context) => Post::query()->where('user_id', $context->request->user()?->getAuthIdentifier());

        return Dashboard::make()->schema([
            Grid::make()->columns(['minWidth' => 280, 'max' => 3])->schema([
                MyPosts::make('my-posts')->sparkline(),
                MyPosts::make('recent-posts')->label(__('dashboard.recent_posts'))->periods([14, 30, 90], default: 14)->appearance('compact'),
                Counter::make('published')->label(__('dashboard.published'))->description(__('dashboard.all_time'))->count(fn (WidgetContext $c) => $mine($c)->where('status', 'published'))->appearance('value-first'),
            ]),
            Grid::make()->columns(['minWidth' => 280, 'max' => 3])->schema([
                Goal::make('quantity-goal')->label(__('dashboard.quantity'))->description(__('dashboard.quantity_description'))->sum($mine, 'quantity')->target(30)->periods([14, 30, 90], default: 30),
                Goal::make('complete-goal')->label(__('dashboard.complete'))->description(__('dashboard.direct_description'))->value(120)->target(100),
                Counter::make('average')->label(__('dashboard.average'))->avg($mine, 'rating')->periods([14, 30, 90], default: 14)->sparkline(),
            ]),
            Grid::make()->columns(['minWidth' => 280, 'max' => 3])->schema([
                Counter::make('custom')->label(__('dashboard.custom'))->description(__('dashboard.custom_description'))->data(fn () => CounterResult::make(12)->compareTo(10, higherIsBetter: false)->sparkline([2, null, 4, 8, 12])),
                Counter::make('empty')->label(__('dashboard.empty'))->avg(fn (WidgetContext $c) => $mine($c)->whereRaw('0 = 1'), 'rating')->periods([14])->sparkline(),
                PublishingSummary::make('summary')->authorize('viewDashboardSummary'),
            ]),
            ...$this->catalogWidgets(),
        ]);
    }

    /** @return list<Grid|Widget> */
    protected function catalogWidgets(): array
    {
        $mine = fn (WidgetContext $c) => Post::query()->where('user_id', $c->request->user()?->getAuthIdentifier());
        $labels = ['draft' => __('dashboard.draft'), 'published' => __('dashboard.published_label')];

        return [
            Grid::make()->columns(['minWidth' => 320, 'max' => 2])->schema([
                PostsByStatus::make('status-bar')->label(__('dashboard.status_bar')),
                PostsByStatus::make('status-donut')->label(__('dashboard.status_donut'))->appearance('donut'),
            ]),
            Chart::make('post-comparison')->label(__('dashboard.post_comparison'))->description(__('dashboard.comparison_description'))->periods([14, 30, 90], default: 30)->series([
                ChartSeries::make('current')->label(__('dashboard.current'))->color('blue')->count($mine),
                ChartSeries::make('previous')->label(__('dashboard.previous'))->color('neutral')->count($mine)->previousPeriod(),
            ]),
            Grid::make()->columns(['minWidth' => 320, 'max' => 2])->schema([
                Chart::make('ratings')->label(__('dashboard.ratings'))->description(__('dashboard.ratings_description'))->appearance('area')->periods([1, 14, 30, 90], default: 30)->series([
                    ChartSeries::make('draft')->label($labels['draft'])->color('orange')->avg(fn (WidgetContext $c) => $mine($c)->where('status', 'draft'), 'rating'),
                    ChartSeries::make('published')->label($labels['published'])->color('blue')->avg(fn (WidgetContext $c) => $mine($c)->where('status', 'published'), 'rating'),
                ]),
                Chart::make('quantity-by-status')->label(__('dashboard.quantities'))->appearance('bar')->groupBy('status')->labels($labels)->periods([14, 30, 90], default: 30)->series([
                    ChartSeries::make('current')->label(__('dashboard.current'))->color('blue')->sum($mine, 'quantity'),
                    ChartSeries::make('previous')->label(__('dashboard.previous'))->color('teal')->sum($mine, 'quantity')->previousPeriod(),
                ]),
            ]),
            TableWidget::make('top-posts')->label(__('dashboard.top_posts'))->description(__('dashboard.top_description'))
                ->query(fn (WidgetContext $c) => $mine($c)->orderByDesc('quantity')->orderBy('id')->limit(5))
                ->periods([1, 14, 30, 90], default: 30)->link(__('dashboard.all_posts'), fn (WidgetContext $c) => url('/'.$c->panel->path().'/posts'))
                ->table(Table::make()->columns([
                    TextColumn::make('title')->label(__('dashboard.title')),
                    PostStatusColumn::make('status')->label(__('dashboard.status')),
                    NumberColumn::make('quantity')->label(__('dashboard.units')),
                    DateColumn::make('created_at')->label(__('dashboard.created')),
                ])),
        ];
    }
}
