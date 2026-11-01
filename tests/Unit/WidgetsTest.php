<?php

namespace Laraloop\Tests\Unit;

use InvalidArgumentException;
use Laraloop\Dashboards\Dashboard;
use Laraloop\Layouts\Grid;
use Laraloop\Tests\DashboardTestCase;
use Laraloop\Tests\Fixtures\Post;
use Laraloop\Widgets\Counter;
use Laraloop\Widgets\CounterResult;
use Laraloop\Widgets\Goal;
use Laraloop\Widgets\GoalResult;
use Laraloop\Widgets\WidgetContext;

class WidgetsTest extends DashboardTestCase
{
    public function test_sources_are_lazy_replaceable_reusable_and_preserve_zero_and_absence(): void
    {
        $calls = 0;
        $base = new class('first') extends Counter
        {
            protected function setUp(): void
            {
                $this->value(10)->appearance('compact');
            }
        };
        $other = $base::make('second')->value(0);
        $this->assertSame(10, $this->metric($base)['value']);
        $this->assertSame(0, $this->metric($other)['value']);
        $widget = Counter::make('custom')->value(function () use (&$calls) {
            $calls++;

            return 99;
        })->data(fn (WidgetContext $c) => CounterResult::make('12.5')->compareTo(-10)->sparkline([null, 1, '2.5']));
        $this->assertSame(0, $calls);
        $data = $this->metric($widget);
        $this->assertSame(0, $calls);
        $this->assertSame(12.5, $data['value']);
        $this->assertSame([null, 1, 2.5], $data['sparkline']['values']);
        $this->assertNull($this->metric(Counter::make('absent')->value(null)->formatUsing(fn () => throw new \LogicException))['text']);
        $goal = $this->metric(Goal::make('target')->value(120)->target(fn (WidgetContext $c) => 100)->formatUsing(fn ($n, WidgetContext $c) => 'units '.$n));
        $this->assertSame(120, $goal['value']);
        $this->assertEquals(120, $goal['percentage']);
        $this->assertSame('120%', $goal['percentageText']);
        $this->assertSame('units 100', $goal['targetText']);
        $this->assertNull($this->metric(Goal::make('none')->data(fn () => GoalResult::make(0, 0)))['percentage']);
    }

    public function test_all_aggregates_preserve_query_and_scopes_without_hydrating_models(): void
    {
        $this->record(['quantity' => 2, 'rating' => 1]);
        $this->record(['quantity' => 6, 'rating' => 3]);
        $this->record(['quantity' => 100, 'rating' => 9, 'user_id' => 2]);
        $query = Post::query()->where('user_id', 1)->selectRaw('quantity + 1 AS projected')->orderBy('title');
        $sql = $query->toSql();
        $bindings = $query->getBindings();
        $retrieved = 0;
        Post::retrieved(function () use (&$retrieved) {
            $retrieved++;
        });
        foreach (['count' => 2, 'sum' => 8, 'avg' => 4, 'min' => 2, 'max' => 6] as $op => $expected) {
            $this->assertEquals($expected, $this->metric(Counter::make($op)->{$op}($query, 'quantity'))['value']);
            $empty = Post::query()->whereRaw('0=1');
            $this->assertSame(in_array($op, ['count', 'sum']) ? 0 : null, $this->metric(Counter::make('empty')->{$op}($empty, 'quantity'))['value']);
        }
        $this->assertSame($sql, $query->toSql());
        $this->assertSame($bindings, $query->getBindings());
        $this->assertSame(0, $retrieved);
        $scoped = Post::query()->withGlobalScope('owner', fn ($q) => $q->where('user_id', 1));
        $this->assertSame(2, $this->metric(Counter::make('scoped')->count($scoped))['value']);
        $this->assertSame(3, $this->metric(Counter::make('unscoped')->count($scoped->withoutGlobalScope('owner')))['value']);
    }

    public function test_invalid_definitions_fail_instead_of_silently_reinterpreting_them(): void
    {
        $cases = [fn () => Counter::make(''), fn () => Counter::make('bad/name'), fn () => Counter::make('x')->periods([]), fn () => Counter::make('x')->periods([1, 1]), fn () => Counter::make('x')->periods(['14']), fn () => Counter::make('x')->periods([0]), fn () => Counter::make('x')->periods([14], 30), fn () => Counter::make('x')->appearance('unknown'), fn () => Dashboard::make()->schema([new \stdClass]), fn () => Dashboard::make()->schema([Counter::make('x'), Grid::make()->schema([Counter::make('x')])]), fn () => $this->metric(Counter::make('x')), fn () => $this->metric(Counter::make('x')->value('invalid')), fn () => $this->metric(Counter::make('x')->value(INF)), fn () => $this->metric(Counter::make('x')->value(1)->compare()->periods([14])), fn () => $this->metric(Counter::make('x')->count(Post::query())->sparkline()), fn () => $this->metric(Counter::make('x')->data(fn () => GoalResult::make(1, 2))), fn () => $this->metric(Goal::make('x')->value(1)), fn () => $this->metric(Goal::make('x')->data(fn () => GoalResult::make(1, 2))->target(2))];
        foreach ($cases as $case) {
            try {
                $case();
                $this->fail('Invalid configuration accepted');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
        foreach ([fn ($q) => $q->groupBy('status'), fn ($q) => $q->havingRaw('1=1'), fn ($q) => $q->distinct(), fn ($q) => $q->limit(1), fn ($q) => $q->offset(0), fn ($q) => $q->union(Post::query()), fn ($q) => $q->withGlobalScope('limited', fn ($b) => $b->limit(1))] as $configure) {
            try {
                $this->metric(Counter::make('x')->count($configure(Post::query())));
                $this->fail('Complex source accepted');
            } catch (InvalidArgumentException $e) {
                $this->assertStringContainsString('data()', $e->getMessage());
            }
        }
    }
}
