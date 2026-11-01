<?php

namespace Laraloop\Tests;

use Carbon\CarbonImmutable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Laraloop\Dashboards\Dashboard;
use Laraloop\Tests\Fixtures\DashboardPanel;
use Laraloop\Tests\Fixtures\DashboardProvider;
use Laraloop\Widgets\Widget;
use Laraloop\Widgets\WidgetContext;

abstract class DashboardTestCase extends AuthenticationTestCase
{
    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), DashboardProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        DashboardPanel::$definition = Dashboard::make();
    }

    protected function setUp(): void
    {
        parent::setUp();
        Schema::table('posts', function (Blueprint $table) {
            $table->integer('quantity')->nullable();
            $table->decimal('rating', 8, 2)->nullable();
        });
    }

    protected function metric(Widget $widget, string $now = '2026-11-01 12:00:00', string $timezone = 'UTC'): array
    {
        return $widget->toData(new WidgetContext(Request::create('/metrics/dashboard'), DashboardPanel::make(), CarbonImmutable::parse($now, $timezone)), '/metrics/dashboard/widgets/'.$widget->name)['data'];
    }
}
