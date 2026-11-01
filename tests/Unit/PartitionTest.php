<?php

namespace Laraloop\Tests\Unit;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Laraloop\Tests\DashboardTestCase;
use Laraloop\Tests\Fixtures\Post;
use Laraloop\Widgets\Partition;
use Laraloop\Widgets\PartitionResult;

class PartitionTest extends DashboardTestCase
{
    public function test_grouped_aggregates_preserve_scope_and_builder_with_one_read(): void
    {
        foreach ([['draft', 2], ['draft', 4], ['published', 10], ['published', null]] as [$status, $quantity]) {
            $this->record(['status' => $status, 'quantity' => $quantity, 'created_at' => '2026-10-31 01:00:00']);
        }
        $this->record(['status' => 'draft', 'quantity' => 900, 'title' => 'Excluded']);
        $query = Post::query()->where('title', '!=', 'Excluded')->select('title')->orderByDesc('id');
        $sql = $query->toSql();
        $bindings = $query->getBindings();
        foreach (['count' => [2, 1], 'sum' => [6, 10], 'avg' => [3, 10], 'min' => [2, 10], 'max' => [4, 10]] as $operation => $expected) {
            $calls = 0;
            $widget = Partition::make('states')->{$operation}(function () use ($query, &$calls) {
                $calls++;

                return $query;
            }, 'quantity')->groupBy('status')->periods([3]);
            DB::flushQueryLog();
            DB::enableQueryLog();
            $data = $this->metric($widget);
            $this->assertCount(1, DB::getQueryLog());
            DB::disableQueryLog();
            $this->assertSame(1, $calls);
            $this->assertEquals($expected, array_column($data['groups'], 'value'));
            $this->assertSame(['s:draft', 's:published'], array_column($data['groups'], 'key'));
            $this->assertEquals(array_sum($expected), $data['total']);
            $this->assertEquals($expected[0] / array_sum($expected) * 100, $data['groups'][0]['percentage']);
        }
        $this->assertSame($sql, $query->toSql());
        $this->assertSame($bindings, $query->getBindings());
        $this->assertSame(0, $this->metric(Partition::make('empty')->count(Post::query()->whereRaw('0=1'))->groupBy('status'))['total']);
    }

    public function test_custom_identity_maps_null_and_source_replacement(): void
    {
        $items = [['key' => null, 'value' => null], ['key' => '', 'value' => 0], ['key' => 'null', 'value' => '3'], ['key' => 'other', 'value' => 1, 'label' => 'Original', 'color' => 'red']];
        $widget = new class('groups') extends Partition
        {
            protected function setUp(): void
            {
                $this->count(fn () => throw new \LogicException('Replaced query'));
            }
        };
        $widget->groupBy('unused')->labels(['' => 'Same', 'null' => 'Same', 'other' => 'Override'])->colors(['other' => 'blue'])->formatUsing(fn ($value) => $value.' units')->data(fn () => PartitionResult::make($items));
        $data = $this->metric($widget);
        $this->assertSame(['n:', 's:', 's:null', 's:other'], array_column($data['groups'], 'key'));
        $this->assertSame([null, 0, 75.0, 25.0], array_column($data['groups'], 'percentage'));
        $this->assertSame([null, '0 units', '3 units', '1 units'], array_column($data['groups'], 'text'));
        $this->assertSame('neutral', $data['groups'][0]['color']);
        $this->assertSame('Override', $data['groups'][3]['label']);
        $this->assertSame('blue', $data['groups'][3]['color']);
        $color = $data['groups'][2]['color'];
        $widget->data(fn () => PartitionResult::make([$items[2]]));
        $this->assertSame($color, $this->metric($widget)['groups'][0]['color']);
        $widget->data(fn () => throw new \LogicException('Replaced data'))->count(Post::query())->groupBy('status');
        $this->assertSame([], $this->metric($widget)['groups']);
    }

    public function test_invalid_results_and_configurations_are_rejected(): void
    {
        $cases = [
            Partition::make('missing')->count(Post::query()),
            Partition::make('grouped')->count(Post::query()->groupBy('status'))->groupBy('status'),
            Partition::make('wrong')->data(fn () => []),
        ];
        foreach ([-1, INF, NAN, 'not a number'] as $value) {
            $cases[] = Partition::make('invalid')->data(fn () => PartitionResult::make([['key' => 'a', 'value' => $value]]));
        }
        $cases[] = Partition::make('overflow')->data(fn () => PartitionResult::make([['key' => 'a', 'value' => PHP_FLOAT_MAX], ['key' => 'b', 'value' => PHP_FLOAT_MAX]]));
        $cases[] = Partition::make('duplicate')->data(fn () => PartitionResult::make([['key' => 1, 'value' => 1], ['key' => '1', 'value' => 2]]));
        $cases[] = Partition::make('color')->data(fn () => PartitionResult::make([['key' => 'a', 'value' => 1, 'color' => 'pink']]));
        foreach ($cases as $widget) {
            try {
                $this->metric($widget);
                $this->fail('Expected an invalid Partition.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
        $data = $this->metric(Partition::make('zero')->data(fn () => PartitionResult::make([['key' => 'a', 'value' => 0], ['key' => 'b', 'value' => null]])));
        $this->assertSame(0, $data['total']);
        $this->assertSame([null, null], array_column($data['groups'], 'percentage'));
    }
}
