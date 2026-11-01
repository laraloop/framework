<?php

namespace Laraloop\Tests\Unit;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Laraloop\Tests\DashboardTestCase;
use Laraloop\Tests\Fixtures\Post;
use Laraloop\Widgets\Chart;
use Laraloop\Widgets\ChartResult;
use Laraloop\Widgets\ChartSeries;

class ChartTest extends DashboardTestCase
{
    public function test_daily_series_keep_real_previous_dates_and_read_once_per_series(): void
    {
        foreach ([['2026-10-27', 2], ['2026-10-29', 4], ['2026-10-30', 10], ['2026-11-01', -2]] as [$day, $quantity]) {
            $this->record(['created_at' => $day.' 01:00:00', 'published_on' => $day, 'quantity' => $quantity]);
        }
        $this->record(['created_at' => '2026-11-01 12:00:00', 'quantity' => 999]);
        $calls = 0;
        $source = function () use (&$calls) {
            $calls++;

            return Post::query();
        };
        $widget = Chart::make('days')->periods([3])->series([
            ChartSeries::make('current')->sum($source, 'quantity')->formatUsing(fn ($value) => $value.' units'),
            ChartSeries::make('previous')->sum($source, 'quantity', 'published_on')->previousPeriod(),
            ChartSeries::make('average')->avg($source, 'quantity'),
        ]);
        DB::flushQueryLog();
        DB::enableQueryLog();
        $data = $this->metric($widget);
        $this->assertCount(3, DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertSame(3, $calls);
        $this->assertSame(['s:2026-10-30', 's:2026-10-31', 's:2026-11-01'], array_column($data['categories'], 'key'));
        $this->assertSame([10, 0, -2], array_column($data['series'][0]['points'], 'value'));
        $this->assertSame(['10 units', '0 units', '-2 units'], array_column($data['series'][0]['points'], 'text'));
        $this->assertSame([2, 0, 4], array_column($data['series'][1]['points'], 'value'));
        $this->assertSame(['Oct 27, 2026', 'Oct 28, 2026', 'Oct 29, 2026'], array_column($data['series'][1]['points'], 'label'));
        $this->assertSame('vs. previous 3 days', $data['series'][1]['periodLabel']);
        $this->assertEquals([10, null, -2], array_column($data['series'][2]['points'], 'value'));
    }

    public function test_category_union_aligns_by_identity_with_aggregate_specific_missing_values(): void
    {
        $this->record(['status' => 'published', 'quantity' => 8, 'created_at' => '2026-10-31 01:00:00']);
        $this->record(['status' => 'draft', 'quantity' => 2, 'created_at' => '2026-10-28 01:00:00']);
        $this->record(['status' => 'draft', 'quantity' => 4, 'created_at' => '2026-10-29 01:00:00']);
        $query = Post::query()->orderByDesc('status');
        $sql = $query->toSql();
        foreach (['count' => [2, 0], 'sum' => [6, 0], 'avg' => [3, null], 'min' => [2, null], 'max' => [4, null]] as $op => $previous) {
            $data = $this->metric(Chart::make('categories')->groupBy('status')->labels(['draft' => 'Same', 'published' => 'Same'])->periods([3])->series([
                ChartSeries::make('current')->{$op}($query, 'quantity'), ChartSeries::make('previous')->{$op}($query, 'quantity')->previousPeriod(),
            ]));
            $this->assertSame(['s:draft', 's:published'], array_column($data['categories'], 'key'));
            $this->assertSame(['Same', 'Same'], array_column($data['categories'], 'label'));
            $this->assertEquals($previous, array_column($data['series'][1]['points'], 'value'));
            $this->assertEquals(in_array($op, ['count', 'sum']) ? 0 : null, $data['series'][0]['points'][0]['value']);
            $this->assertNull($data['series'][1]['points'][0]['label']);
        }
        $this->assertSame($sql, $query->toSql());
        $data = $this->metric(Chart::make('empty')->groupBy('status')->labels(['invented' => 'Not data'])->series([ChartSeries::make('empty')->count(Post::query()->whereRaw('0=1'))]));
        $this->assertSame([], $data['categories']);
        $this->assertSame([], $data['series'][0]['points']);
    }

    public function test_custom_results_preserve_order_text_gaps_and_replace_sources(): void
    {
        $result = ChartResult::make([['key' => 'b', 'label' => 'Second'], ['key' => 'a', 'label' => 'First']], [
            ['key' => 'custom', 'label' => 'Custom', 'previousPeriod' => true, 'periodLabel' => 'Earlier', 'points' => [['key' => 'a', 'value' => '-2.5', 'text' => 'USD -2.50', 'label' => 'Actual period']]],
        ]);
        $widget = Chart::make('custom')->series([ChartSeries::make('unused')->count(fn () => throw new \LogicException('Replaced'))])->labels(['b' => 'Override'])->data(fn () => $result);
        $data = $this->metric($widget);
        $this->assertSame(['b', 'a'], array_column($data['categories'], 'key'));
        $this->assertSame('Override', $data['categories'][0]['label']);
        $this->assertSame([null, -2.5], array_column($data['series'][0]['points'], 'value'));
        $this->assertSame([null, 'USD -2.50'], array_column($data['series'][0]['points'], 'text'));
        $this->assertSame('Actual period', $data['series'][0]['points'][1]['label']);
        $widget->data(fn () => throw new \LogicException('Replaced'))->groupBy('status')->series([ChartSeries::make('automatic')->count(Post::query())]);
        $this->assertSame([], $this->metric($widget)['categories']);
    }

    public function test_invalid_axes_points_and_series_fail_before_queries(): void
    {
        $category = [['key' => 'a', 'label' => 'A']];
        $series = [['key' => 'one', 'label' => 'One', 'points' => []]];
        $cases = [Chart::make('missing'), Chart::make('daily')->series([ChartSeries::make('one')->count(Post::query())]), Chart::make('previous')->groupBy('status')->series([ChartSeries::make('one')->count(Post::query())->previousPeriod()])];
        foreach ([[$category, []], [[$category[0], $category[0]], $series], [$category, [$series[0], $series[0]]], [$category, [['key' => 'one', 'label' => 'One', 'points' => [['key' => 'unknown', 'value' => 1]]]]], [$category, [['key' => 'one', 'label' => 'One', 'points' => [['key' => 'a', 'value' => 1], ['key' => 'a', 'value' => 2]]]]], [$category, [['key' => 'one', 'label' => 'One', 'points' => [['key' => 'a', 'value' => INF]]]]]] as [$categories, $items]) {
            $cases[] = Chart::make('invalid')->data(fn () => ChartResult::make($categories, $items));
        }
        foreach ($cases as $widget) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            try {
                $this->metric($widget);
                $this->fail('Expected invalid Chart.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
            $this->assertCount(0, DB::getQueryLog());
            DB::disableQueryLog();
        }
    }
}
