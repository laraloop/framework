<?php

declare(strict_types=1);

namespace App\Laraloop;

use App\Laraloop\Widgets\MyPosts;
use App\Laraloop\Widgets\PublishingSummary;
use App\Models\Post;
use Laraloop\Accounts\Account;
use Laraloop\Dashboards\Dashboard;
use Laraloop\Layouts\Grid;
use Laraloop\Widgets\Counter;
use Laraloop\Widgets\CounterResult;
use Laraloop\Widgets\Goal;
use Laraloop\Widgets\WidgetContext;

class DashboardPanel extends AuthenticationPanel
{
    protected static string $key = 'app:panel:dashboard';

    protected static string $path = 'dashboard-demo';

    protected static bool $passwordReset = false;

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
        ]);
    }
}
