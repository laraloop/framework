<?php

namespace Laraloop\Tests\Unit;

use Illuminate\Validation\ValidationException;
use Laraloop\Tables\Filters\BooleanFilter;
use Laraloop\Tables\Filters\DateRangeFilter;
use Laraloop\Tables\Filters\NumberFilter;
use Laraloop\Tables\Filters\Operator;
use Laraloop\Tables\Filters\PowerSearchValue;
use Laraloop\Tables\Filters\SearchFilter;
use Laraloop\Tables\Filters\SelectFilter;
use Laraloop\Tables\Filters\TextFilter;
use Laraloop\Tables\Filters\TrashedFilter;
use Laraloop\Tests\TestCase;

class FilterTest extends TestCase
{
    public function test_numeric_codec_checks_shape_independently_of_filter_constraints(): void
    {
        foreach (['integer', 'float'] as $type) {
            foreach ([0, -2, 1.0, 1.5, 9007199254740992] as $value) {
                $native = ['type' => $type, 'value' => $value];
                $this->assertTrue(PowerSearchValue::representable($native, $type));
                $this->assertSame($value, PowerSearchValue::decode($native, $type));
            }
            foreach (['0', '1.3', '1,3', false, true, [], null, INF, -INF, NAN] as $value) {
                $native = ['type' => $type, 'value' => $value];
                $this->assertFalse(PowerSearchValue::representable($native, $type));
                $this->assertInvalid(fn () => PowerSearchValue::decode($native, $type));
            }
            $this->assertFalse(PowerSearchValue::representable(['type' => $type], $type));
            $this->assertInvalid(fn () => PowerSearchValue::decode(['type' => $type], $type));
            $this->assertInvalid(fn () => PowerSearchValue::decode(['type' => 'string', 'value' => 1], $type));
        }
    }

    public function test_text_and_numeric_operator_labels_use_both_catalogs(): void
    {
        foreach (['en', 'it'] as $locale) {
            app()->setLocale($locale);
            foreach ([TextFilter::make('title')->operators([Operator::NOT_CONTAINS, Operator::STARTS_WITH, Operator::ENDS_WITH]), NumberFilter::make('amount')->operators([Operator::GREATER_THAN, Operator::GREATER_THAN_OR_EQUAL, Operator::LESS_THAN, Operator::LESS_THAN_OR_EQUAL])] as $filter) {
                foreach ($filter->toData()['operators'] as $operator) {
                    $this->assertSame(__('laraloop::messages.'.$operator['key']), $operator['label']);
                    $this->assertNotSame('laraloop::messages.'.$operator['key'], $operator['label']);
                }
            }
        }
    }

    public function test_time_codec_accepts_only_strings_without_changing_the_other_native_types(): void
    {
        $codec = PowerSearchValue::class;
        $this->assertTrue($codec::representable(['type' => 'time', 'value' => '10:07'], 'time'));
        $this->assertSame('10:07', $codec::decode(['type' => 'time', 'value' => '10:07'], 'time'));
        foreach ([null, [], 0, false] as $value) {
            $this->assertFalse($codec::representable(['type' => 'time', 'value' => $value], 'time'));
        }
        $this->assertFalse($codec::representable(['type' => 'string', 'value' => '10:07'], 'time'));
        $this->assertFalse($codec::representable(['type' => 'date_absolute', 'value' => 1], 'date_absolute'));
    }

    public function test_quick_filter_uses_the_final_default_value_contract_and_setter_order_is_irrelevant(): void
    {
        $this->assertFalse(SelectFilter::make('status')->toData()['quickFilter']);
        foreach ([SelectFilter::make('status')->quickFilter()->operators([Operator::IS_NOT_ONE_OF, Operator::IS]), SelectFilter::make('status')->operators([Operator::IS_NOT_ONE_OF, Operator::IS])->quickFilter()] as $filter) {
            $data = $filter->options(['draft' => 'Draft'])->toData();
            $this->assertTrue($data['quickFilter']);
            $this->assertSame(Operator::IS_NOT_ONE_OF, $data['defaultOperator']);
            $this->assertSame('enum_list', $data['operators'][0]['value']['type']);
        }
        foreach ([BooleanFilter::make('featured'), TrashedFilter::make()] as $filter) {
            $this->assertSame('enum', $filter->quickFilter()->toData()['operators'][0]['value']['type']);
            $this->assertFalse($filter->quickFilter(false)->toData()['quickFilter']);
        }
        $custom = new class('custom') extends SelectFilter
        {
            protected function valueDefinition(string $operator): array
            {
                return ['type' => 'custom'];
            }
        };
        foreach ([SelectFilter::make('empty')->operators([Operator::IS_NULL]), DateRangeFilter::make('date'), SearchFilter::make('search'), $custom] as $filter) {
            try {
                $filter->quickFilter()->toData();
                $this->fail('Incompatible quick filter accepted');
            } catch (\InvalidArgumentException $error) {
                $this->assertStringContainsString($filter->name, $error->getMessage());
            }
        }
    }

    public function test_custom_quick_filter_requires_a_complete_final_descriptor(): void
    {
        $filter = new class('status') extends SelectFilter
        {
            public array $descriptor = ['type' => 'custom', 'renderer' => 'test:select', 'props' => []];

            protected function valueDefinition(string $operator): array
            {
                return $this->descriptor;
            }
        };
        foreach ([(clone $filter)->quickFilter()->operators([Operator::IS_NOT, Operator::IS]), (clone $filter)->operators([Operator::IS_NOT, Operator::IS])->quickFilter()] as $configured) {
            $data = $configured->toData();
            $this->assertTrue($data['quickFilter']);
            $this->assertSame(Operator::IS_NOT, $data['defaultOperator']);
            $this->assertSame($filter->descriptor, $data['operators'][0]['value']);
        }
        foreach ([
            ['type' => 'custom', 'props' => []],
            ['type' => 'custom', 'renderer' => ' ', 'props' => []],
            ['type' => 'custom', 'renderer' => 1, 'props' => []],
            ['type' => 'custom', 'renderer' => 'test:select'],
            ['type' => 'custom', 'renderer' => 'test:select', 'props' => 'invalid'],
        ] as $descriptor) {
            $invalid = clone $filter;
            $invalid->descriptor = $descriptor;
            try {
                $invalid->quickFilter()->toData();
                $this->fail('Incomplete custom quick filter accepted');
            } catch (\InvalidArgumentException $error) {
                $this->assertStringContainsString('status', $error->getMessage());
            }
        }
    }

    public function test_select_catalog_lists_zero_and_explicit_initial_operator(): void
    {
        $filter = SelectFilter::make('status')->options(['0' => 'Zero', 'draft' => 'Draft']);
        $this->assertSame([Operator::IS], $filter->getOperators());
        $filter->operators([Operator::IS_NOT, Operator::IS, Operator::IS_ONE_OF, Operator::IS_NULL]);
        $this->assertSame(Operator::IS_NOT, $filter->toData()['defaultOperator']);
        $this->assertSame('0', $filter->validate(['type' => 'enum', 'value' => '0'], Operator::IS));
        $this->assertSame(['0', 'draft'], $filter->validate(['type' => 'enum_list', 'value' => ['0', 'draft']], Operator::IS_ONE_OF));
        $this->assertNull($filter->validate(['type' => 'empty'], Operator::IS_NULL));
        foreach ([['type' => 'enum_list', 'value' => []], ['type' => 'enum_list', 'value' => ['unknown']]] as $value) {
            $this->assertInvalid(fn () => $filter->validate($value, Operator::IS_ONE_OF));
        }
        $this->assertInvalid(fn () => $filter->validate(['type' => 'empty', 'value' => 'draft'], Operator::IS_NULL));
        $this->expectException(\InvalidArgumentException::class);
        $filter->operators([Operator::BETWEEN]);
    }

    public function test_boolean_is_explicit_and_custom_json_reuses_rules_without_mutating_definition(): void
    {
        $boolean = BooleanFilter::make('featured');
        $this->assertFalse($boolean->validate(['type' => 'enum', 'value' => '0'], Operator::IS));
        $this->assertTrue($boolean->validate(['type' => 'enum', 'value' => '1'], Operator::IS));
        $this->assertInvalid(fn () => $boolean->validate(['type' => 'enum', 'value' => 'false'], Operator::IS));
        $custom = new class('status') extends SelectFilter
        {
            protected function valueDefinition(string $operator): array
            {
                return ['type' => 'custom', 'renderer' => 'test:select', 'props' => []];
            }
        };
        $custom->options(['draft' => 'Draft']);
        $before = $custom->toData();
        $this->assertSame('draft', $custom->validate(['type' => 'custom', 'value' => '"draft"'], Operator::IS));
        foreach (['draft', 'null', 'false', '"other"', '["draft"]'] as $value) {
            $this->assertInvalid(fn () => $custom->validate(['type' => 'custom', 'value' => $value], Operator::IS));
        }
        $this->assertSame($before, $custom->toData());
        $customBoolean = new class('featured') extends BooleanFilter
        {
            protected function valueDefinition(string $operator): array
            {
                return ['type' => 'custom'];
            }
        };
        $this->assertFalse($customBoolean->validate(['type' => 'custom', 'value' => 'false'], Operator::IS));
    }

    public function test_date_range_keeps_utc_day_and_rejects_incomplete_inverted_or_non_day_values(): void
    {
        config(['app.timezone' => 'Pacific/Honolulu']);
        $filter = DateRangeFilter::make('published_on');
        $day = strtotime('2026-10-22 UTC');
        $range = fn ($start, $end) => ['type' => 'date_range', 'value' => ['start' => ['type' => 'ABSOLUTE', 'unixSeconds' => $start], 'end' => ['type' => 'ABSOLUTE', 'unixSeconds' => $end]]];
        $this->assertSame(['start' => '2026-10-22', 'end' => '2026-10-22'], $filter->validate($range($day, $day), Operator::BETWEEN));
        $this->assertInvalid(fn () => $filter->validate($range($day, $day - 86400), Operator::BETWEEN));
        $this->assertInvalid(fn () => $filter->validate($range($day + 1, $day + 86400), Operator::BETWEEN));
        $this->assertInvalid(fn () => $filter->validate(['type' => 'date_range', 'value' => ['start' => ['type' => 'NOW']]], Operator::BETWEEN));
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
