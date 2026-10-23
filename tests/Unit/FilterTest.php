<?php

namespace Laraloop\Tests\Unit;

use Illuminate\Validation\ValidationException;
use Laraloop\Tables\Filters\BooleanFilter;
use Laraloop\Tables\Filters\DateRangeFilter;
use Laraloop\Tables\Filters\SelectFilter;
use Laraloop\Tests\TestCase;

class FilterTest extends TestCase
{
    public function test_select_catalog_lists_zero_and_explicit_initial_operator(): void
    {
        $filter = SelectFilter::make('status')->options(['0' => 'Zero', 'draft' => 'Draft']);
        $this->assertSame(['is'], $filter->getOperators());
        $filter->operators(['is_not', 'is', 'is_one_of', 'is_null']);
        $this->assertSame('is_not', $filter->toData()['defaultOperator']);
        $this->assertSame('0', $filter->validate(['type' => 'enum', 'value' => '0'], 'is'));
        $this->assertSame(['0', 'draft'], $filter->validate(['type' => 'enum_list', 'value' => ['0', 'draft']], 'is_one_of'));
        $this->assertNull($filter->validate(['type' => 'empty'], 'is_null'));
        foreach ([['type' => 'enum_list', 'value' => []], ['type' => 'enum_list', 'value' => ['unknown']]] as $value) {
            $this->assertInvalid(fn () => $filter->validate($value, 'is_one_of'));
        }
        $this->assertInvalid(fn () => $filter->validate(['type' => 'empty', 'value' => 'draft'], 'is_null'));
        $this->expectException(\InvalidArgumentException::class);
        $filter->operators(['between']);
    }

    public function test_boolean_is_explicit_and_custom_json_reuses_rules_without_mutating_definition(): void
    {
        $boolean = BooleanFilter::make('featured');
        $this->assertFalse($boolean->validate(['type' => 'enum', 'value' => '0'], 'is'));
        $this->assertTrue($boolean->validate(['type' => 'enum', 'value' => '1'], 'is'));
        $this->assertInvalid(fn () => $boolean->validate(['type' => 'enum', 'value' => 'false'], 'is'));
        $custom = new class('status') extends SelectFilter
        {
            protected function valueDefinition(string $operator): array
            {
                return ['type' => 'custom', 'editor' => 'test:select', 'props' => []];
            }
        };
        $custom->options(['draft' => 'Draft']);
        $before = $custom->toData();
        $this->assertSame('draft', $custom->validate(['type' => 'custom', 'value' => '"draft"'], 'is'));
        foreach (['draft', 'null', 'false', '"other"', '["draft"]'] as $value) {
            $this->assertInvalid(fn () => $custom->validate(['type' => 'custom', 'value' => $value], 'is'));
        }
        $this->assertSame($before, $custom->toData());
        $customBoolean = new class('featured') extends BooleanFilter
        {
            protected function valueDefinition(string $operator): array
            {
                return ['type' => 'custom'];
            }
        };
        $this->assertFalse($customBoolean->validate(['type' => 'custom', 'value' => 'false'], 'is'));
    }

    public function test_date_range_keeps_utc_day_and_rejects_incomplete_inverted_or_non_day_values(): void
    {
        config(['app.timezone' => 'Pacific/Honolulu']);
        $filter = DateRangeFilter::make('published_on');
        $day = strtotime('2026-10-22 UTC');
        $range = fn ($start, $end) => ['type' => 'date_range', 'value' => ['start' => ['type' => 'ABSOLUTE', 'unixSeconds' => $start], 'end' => ['type' => 'ABSOLUTE', 'unixSeconds' => $end]]];
        $this->assertSame(['start' => '2026-10-22', 'end' => '2026-10-22'], $filter->validate($range($day, $day), 'between'));
        $this->assertInvalid(fn () => $filter->validate($range($day, $day - 86400), 'between'));
        $this->assertInvalid(fn () => $filter->validate($range($day + 1, $day + 86400), 'between'));
        $this->assertInvalid(fn () => $filter->validate(['type' => 'date_range', 'value' => ['start' => ['type' => 'NOW']]], 'between'));
    }

    private function assertInvalid(callable $callback): void
    {
        try {
            $callback();
            $this->fail('Expected a Laravel validation failure.');
        } catch (ValidationException $exception) {
            $this->assertNotEmpty($exception->errors());
        }
    }
}
