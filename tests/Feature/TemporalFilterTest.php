<?php

namespace Laraloop\Tests\Feature;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Laraloop\Tables\Filters\DateFilter;
use Laraloop\Tables\Filters\DateTimeFilter;
use Laraloop\Tables\Filters\Filter;
use Laraloop\Tables\Filters\Operator;
use Laraloop\Tables\Filters\TimeFilter;
use Laraloop\Tables\Query\TableQuery;
use Laraloop\Tables\Table;
use Laraloop\Tests\TestCase;

class TemporalFilterTest extends TestCase
{
    private const OPERATORS = [Operator::IS, Operator::IS_NOT, Operator::BEFORE, Operator::AFTER, Operator::IS_NULL, Operator::IS_NOT_NULL];

    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('temporal_samples', function (Blueprint $table): void {
            $table->id();
            $table->integer('owner')->default(1);
            $table->string('value')->nullable();
        });
    }

    private function model(): Model
    {
        return new class extends Model
        {
            protected $table = 'temporal_samples';
        };
    }

    private function ids(Filter $filter, string $operator, ?string $value = null): array
    {
        $native = in_array($operator, [Operator::IS_NULL, Operator::IS_NOT_NULL], true) ? ['type' => 'empty'] : ($filter instanceof TimeFilter ? ['type' => 'time', 'value' => $value] : ['type' => 'custom', 'value' => json_encode($value)]);
        $validated = $filter->validate($native, $operator);
        $query = $this->model()->newQuery()->where('owner', 1);
        $filter->apply($query, $validated, $operator);

        return $query->orderBy('id')->pluck('id')->all();
    }

    private function samples(array $values): void
    {
        foreach ($values as $value) {
            DB::table('temporal_samples')->insert(['value' => $value]);
        }
        // Negations must never escape the outer resource scope.
        DB::table('temporal_samples')->insert(['owner' => 2, 'value' => end($values)]);
    }

    public function test_date_compares_days_and_null_without_changing_scope(): void
    {
        $this->samples([null, '2026-11-02', '2026-11-03 10:07:45', '2026-11-03 23:59:59', '2026-11-04']);
        $filter = DateFilter::make('value')->operators(self::OPERATORS);
        foreach ([Operator::IS => [3, 4], Operator::IS_NOT => [2, 5], Operator::BEFORE => [2], Operator::AFTER => [5], Operator::IS_NULL => [1], Operator::IS_NOT_NULL => [2, 3, 4, 5]] as $operator => $expected) {
            $this->assertSame($expected, $this->ids($filter, $operator, '2026-11-03'));
        }
    }

    public function test_datetime_compares_a_second_in_the_application_timezone_including_fractions(): void
    {
        config(['app.timezone' => 'America/New_York']);
        $this->samples([null, '2026-11-03 18:07:44.999999', '2026-11-03 18:07:45', '2026-11-03 18:07:45.999999', '2026-11-03 18:07:46']);
        $filter = DateTimeFilter::make('value')->timezone('Europe/Zurich')->operators(self::OPERATORS);
        foreach ([Operator::IS => [3, 4], Operator::IS_NOT => [2, 5], Operator::BEFORE => [2], Operator::AFTER => [5], Operator::IS_NULL => [1], Operator::IS_NOT_NULL => [2, 3, 4, 5]] as $operator => $expected) {
            $this->assertSame($expected, $this->ids($filter, $operator, '2026-11-04T00:07:45'));
        }
        $value = $filter->validate(['type' => 'custom', 'value' => '"2026-11-04T00:07"'], Operator::IS);
        $this->assertSame('2026-11-03T18:07:00-05:00', $value->format('c'));
    }

    public function test_time_compares_minutes_without_truncating_filter_input_and_handles_end_of_day(): void
    {
        $this->samples([null, '00:00:00', '10:06:59', '10:07:00', '10:07:45', '10:08:00', '23:59:59']);
        $filter = TimeFilter::make('value')->operators(self::OPERATORS);
        foreach ([Operator::IS => [4, 5], Operator::IS_NOT => [2, 3, 6, 7], Operator::BEFORE => [2, 3], Operator::AFTER => [6, 7], Operator::IS_NULL => [1], Operator::IS_NOT_NULL => [2, 3, 4, 5, 6, 7]] as $operator => $expected) {
            $this->assertSame($expected, $this->ids($filter, $operator, '10:07'));
        }
        $this->assertSame([4, 5], $this->ids($filter, Operator::IS, '10:07:00'));
        $this->assertSame([2], $this->ids($filter, Operator::IS, '00:00'));
        $this->assertSame([7], $this->ids($filter, Operator::IS, '23:59'));
        $this->assertSame([], $this->ids($filter, Operator::AFTER, '23:59'));
        $this->assertSame([2, 3, 4, 5, 6], $this->ids($filter, Operator::IS_NOT, '23:59'));
    }

    public function test_datetime_end_of_domain_is_open_and_dst_uses_elapsed_seconds(): void
    {
        config(['app.timezone' => 'UTC']);
        $this->samples([null, '9999-12-31 23:59:58', '9999-12-31 23:59:59.123456']);
        $filter = DateTimeFilter::make('value')->operators(self::OPERATORS);
        $this->assertSame([3], $this->ids($filter, Operator::IS, '9999-12-31T23:59:59'));
        $this->assertSame([2], $this->ids($filter, Operator::IS_NOT, '9999-12-31T23:59:59'));
        $this->assertSame([], $this->ids($filter, Operator::AFTER, '9999-12-31T23:59:59'));
        $filter->timezone('Europe/Zurich');
        foreach (['2026-03-29T01:59:59', '2026-10-25T02:59:59'] as $local) {
            $value = $filter->validate(['type' => 'custom', 'value' => json_encode($local)], Operator::IS);
            $query = $this->model()->newQuery();
            $filter->apply($query, $value, Operator::IS);
            $bounds = $query->getBindings();
            $this->assertSame(1.0, CarbonImmutable::parse($bounds[0], 'UTC')->diffInSeconds(CarbonImmutable::parse($bounds[1], 'UTC')));
        }
    }

    public function test_filters_reject_timezone_conversion_outside_the_domain_and_preserve_invalid_criteria(): void
    {
        foreach ([
            ['UTC', 'America/New_York', '9999-12-31T23:59:59'],
            ['UTC', 'Europe/Zurich', '0001-01-01T00:00:00'],
            ['Europe/Zurich', 'UTC', '9999-12-31T23:59:59'],
            ['America/New_York', 'UTC', '0001-01-01T00:00:00'],
        ] as [$appTimezone, $filterTimezone, $input]) {
            config(['app.timezone' => $appTimezone]);
            $filter = DateTimeFilter::make('value')->timezone($filterTimezone);
            $condition = ['field' => 'value', 'operator' => Operator::IS, 'value' => ['type' => 'custom', 'value' => json_encode($input)]];
            try {
                $filter->validate($condition['value'], Operator::IS);
                $this->fail('Converted filter outside the domain accepted');
            } catch (ValidationException $error) {
                $this->assertNotEmpty($error->errors()['value']);
            }
            $query = new TableQuery(Table::make()->filters([$filter]), ['filters' => json_encode([$condition])]);
            $this->assertFalse($query->data->valid());
            $this->assertSame([$condition], $query->data->filters);
            foreach (['0001-01-02T12:00:00', '9999-12-30T12:00:00'] as $valid) {
                $value = $filter->validate(['type' => 'custom', 'value' => json_encode($valid)], Operator::IS);
                $this->assertSame($valid, $value->setTimezone($filterTimezone)->format('Y-m-d\TH:i:s'));
            }
        }
    }

    public function test_invalid_values_are_validation_errors_and_native_descriptor_defaults_are_small(): void
    {
        foreach ([DateFilter::make('value'), DateTimeFilter::make('value')->timezone('Europe/Zurich'), TimeFilter::make('value')] as $filter) {
            $this->assertSame([Operator::IS], $filter->getOperators());
            $descriptor = $filter->toData()['operators'][0]['value'];
            $type = $filter instanceof TimeFilter ? 'time' : 'custom';
            $this->assertSame($type, $descriptor['type']);
            $invalid = $filter instanceof TimeFilter ? ['24:00', '10:07:45', '10:07:01', '10:60', '10:07Z'] : ($filter instanceof DateTimeFilter ? ['2026-02-30T10:00', '2026-03-29T02:30', '2026-11-03T10:00Z'] : ['0000-01-01', '2026-02-30', '2026-11-03T00:00']);
            foreach ($invalid as $value) {
                try {
                    $filter->validate(['type' => $type, 'value' => $type === 'custom' ? json_encode($value) : $value], Operator::IS);
                    $this->fail('Invalid filter accepted');
                } catch (ValidationException $error) {
                    $this->assertNotEmpty($error->errors()['value']);
                }
            }
            foreach ([[], false, 0, null] as $value) {
                try {
                    $filter->validate(['type' => $type, 'value' => $type === 'custom' ? json_encode($value) : $value], Operator::IS);
                    $this->fail('Non-string filter accepted');
                } catch (ValidationException $error) {
                    $this->assertNotEmpty($error->errors());
                }
            }
        }
    }

    public function test_apply_callback_receives_normalized_values_and_remains_grouped(): void
    {
        $this->samples([null, 'match']);
        foreach ([DateFilter::make('value'), DateTimeFilter::make('value')->timezone('Europe/Zurich'), TimeFilter::make('value')] as $filter) {
            $filter->applyUsing(function ($query, $value, $operator) use ($filter): void {
                $this->assertSame(Operator::IS, $operator);
                if ($filter instanceof DateTimeFilter) {
                    $this->assertInstanceOf(CarbonImmutable::class, $value);
                    $this->assertSame('2026-11-03T09:07:00+00:00', $value->format('c'));
                } else {
                    $this->assertSame($filter instanceof TimeFilter ? '10:07' : '2026-11-03', $value);
                }
                $query->whereNull('value')->orWhere('value', 'match');
            });
            $this->assertSame([1, 2], $this->ids($filter, Operator::IS, $filter instanceof TimeFilter ? '10:07:00' : ($filter instanceof DateTimeFilter ? '2026-11-03T10:07' : '2026-11-03')));
        }
    }
}
