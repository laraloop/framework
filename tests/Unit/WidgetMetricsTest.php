<?php

namespace Laraloop\Tests\Unit;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Laraloop\Tests\DashboardTestCase;
use Laraloop\Tests\Fixtures\Post;
use Laraloop\Widgets\Chart;
use Laraloop\Widgets\ChartSeries;
use Laraloop\Widgets\Counter;
use Laraloop\Widgets\CounterResult;
use Laraloop\Widgets\Goal;
use Laraloop\Widgets\Partition;
use Laraloop\Widgets\WidgetPeriod;

class WidgetMetricsTest extends DashboardTestCase
{
    public function test_calendar_windows_include_start_exclude_end_and_fill_missing_days(): void
    {
        foreach ([['2026-10-27 00:00:00', 1], ['2026-10-29 23:59:59', 3], ['2026-10-30 00:00:00', 10], ['2026-11-01 11:59:59', 20], ['2026-11-01 12:00:00', 999], ['2026-10-26 23:59:59', 999]] as [$at,$quantity]) {
            $this->record(['created_at' => $at, 'quantity' => $quantity]);
        }
        $calls = 0;
        $query = fn () => Post::query();
        $widget = Counter::make('quantity')->sum(function () use (&$calls, $query) {
            $calls++;

            return $query();
        }, 'quantity')->periods([3])->compare(true)->sparkline();
        DB::enableQueryLog();
        $data = $this->metric($widget);
        $reads = DB::getQueryLog();
        DB::disableQueryLog();
        $this->assertSame(1, $calls);
        $this->assertCount(3, $reads);
        $this->assertSame(30, $data['value']);
        $this->assertEquals(650, $data['comparison']['percent']);
        $this->assertSame([10, 0, 20], $data['sparkline']['values']);
        foreach ([Counter::make('simple')->count($query()), Counter::make('comparison')->count($query())->periods([3])->compare(), Counter::make('series')->count($query())->periods([3])->sparkline()] as $i => $w) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->metric($w);
            $this->assertCount($i === 0 ? 1 : 2, DB::getQueryLog());
            DB::disableQueryLog();
        }
    }

    public function test_date_columns_and_midnight_use_disjoint_calendar_bounds(): void
    {
        foreach (['2026-10-27', '2026-10-29', '2026-10-30', '2026-11-01'] as $date) {
            $this->record(['published_on' => $date]);
        }
        $widget = Counter::make('dates')->count(Post::query(), dateColumn: 'published_on')->periods([3])->compare()->sparkline();
        $data = $this->metric($widget);
        $this->assertSame(2, $data['value']);
        $this->assertEquals(0, $data['comparison']['percent']);
        $this->assertSame([1, 0, 1], $data['sparkline']['values']);
        $midnight = $this->metric($widget, '2026-11-01 00:00:00');
        $this->assertSame(1, $midnight['value']);
        $this->assertSame([1, 0, 0], $midnight['sparkline']['values']);
        foreach (['2026-03-30 12:00:00', '2026-10-26 12:00:00'] as $at) {
            $now = CarbonImmutable::parse($at, 'Europe/Zurich');
            $period = new WidgetPeriod(3, $now);
            $this->assertSame($now->startOfDay()->subDays(2)->toIso8601String(), $period->start->toIso8601String());
            $this->assertSame($period->start, $period->previousEnd);
            $this->assertSame('Europe/Zurich', $period->timezone);
            $this->assertNotEquals(48, $period->start->diffInHours($now->startOfDay()));
        }
    }

    public function test_sql_averages_are_weighted_and_null_series_stay_absent(): void
    {
        foreach ([['2026-10-30', 2], ['2026-10-30', 4], ['2026-11-01', 12], ['2026-10-31', null]] as [$day,$quantity]) {
            $this->record(['created_at' => $day.' 01:00:00', 'quantity' => $quantity]);
        }
        $data = $this->metric(Counter::make('average')->avg(Post::query(), 'quantity')->periods([3])->sparkline());
        $this->assertEquals(6, $data['value']);
        $this->assertEquals([3, null, 12], $data['sparkline']['values']);
        foreach (['count', 'sum', 'avg', 'min', 'max'] as $op) {
            $data = $this->metric(Counter::make('empty')->{$op}(Post::query()->whereRaw('0=1'), 'quantity')->periods([3])->sparkline());
            $this->assertSame(array_fill(0, 3, in_array($op, ['count', 'sum']) ? 0 : null), $data['sparkline']['values']);
        }
    }

    public function test_grouped_all_null_values_keep_aggregate_semantics(): void
    {
        foreach (['2026-10-28', '2026-10-31'] as $day) {
            $this->record(['status' => 'draft', 'quantity' => null, 'created_at' => $day.' 01:00:00']);
        }

        foreach (['count' => 0, 'sum' => 0, 'avg' => null, 'min' => null, 'max' => null] as $operation => $expected) {
            $partition = $this->metric(Partition::make('null-group')
                ->{$operation}(Post::query(), 'quantity')->groupBy('status')->periods([3]));
            $this->assertSame(['s:draft'], array_column($partition['groups'], 'key'));
            $this->assertSame($expected, $partition['groups'][0]['value'], $operation);
            $this->assertSame($expected === null ? null : '0', $partition['groups'][0]['text']);

            $chart = $this->metric(Chart::make('null-series')->groupBy('status')->periods([3])->series([
                ChartSeries::make('current')->{$operation}(Post::query(), 'quantity'),
                ChartSeries::make('previous')->{$operation}(Post::query(), 'quantity')->previousPeriod(),
            ]));
            $this->assertSame(['s:draft'], array_column($chart['categories'], 'key'));
            foreach ($chart['series'] as $series) {
                $this->assertSame($expected, $series['points'][0]['value'], $operation);
                $this->assertSame($expected === null ? null : '0', $series['points'][0]['text']);
            }
        }
    }

    public function test_comparison_direction_sentiment_rounding_and_goal_validity_are_distinct(): void
    {
        foreach ([[0, 0, null, 'flat', 'neutral'], [5, 0, true, 'up', 'favorable'], [-5, -10, false, 'up', 'unfavorable'], [null, 10, true, null, 'neutral'], [0, 10, null, 'down', 'neutral']] as [$value,$previous,$higher,$direction,$sentiment]) {
            $c = $this->metric(Counter::make('custom')->data(fn () => CounterResult::make($value)->compareTo($previous, $higher)))['comparison'];
            $this->assertSame($direction, $c['direction']);
            $this->assertSame($sentiment, $c['sentiment']);
            if ($previous === 0 || $value === null) {
                $this->assertNull($c['percent']);
            } else {
                $this->assertEquals(($value - $previous) / abs($previous) * 100, $c['percent']);
            }
        }
        $this->assertSame('0%', $this->metric(Counter::make('round')->data(fn () => CounterResult::make(100.001)->compareTo(100)))['comparison']['text']);
        app()->setLocale('it');
        $this->assertSame('+12,5%', $this->metric(Counter::make('it')->data(fn () => CounterResult::make(9)->compareTo(8)))['comparison']['text']);
        foreach ([[null, 10], [1, null], [-1, 10], [1, 0], [1, -1]] as [$value,$target]) {
            $this->assertNull($this->metric(Goal::make('goal')->value($value)->target($target))['percentage']);
        }
    }
}
