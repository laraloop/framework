<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Laraloop\Tables\Filters\NumberFilter;
use Laraloop\Tables\Filters\Operator;
use Laraloop\Tests\TestCase;

class NumberFilterTest extends TestCase
{
    public function test_native_descriptor_configuration_and_setter_order(): void
    {
        $filter = NumberFilter::make('amount');
        $this->assertSame([Operator::IS], $filter->getOperators());
        $this->assertSame(['type' => 'float'], $filter->toData()['operators'][0]['value']);
        foreach ([$filter->integer()->min(0)->max(5), NumberFilter::make('amount')->max(5)->min(0)->integer()] as $configured) {
            $configured->units('points')->operators([Operator::LESS_THAN, Operator::IS_NULL]);
            $data = $configured->toData();
            $this->assertSame(Operator::LESS_THAN, $data['defaultOperator']);
            $this->assertSame(['type' => 'integer', 'minValue' => 0, 'maxValue' => 5, 'units' => 'points'], $data['operators'][0]['value']);
            $this->assertSame(['type' => 'empty'], $data['operators'][1]['value']);
            $this->assertSame(['type' => 'float'], $configured->min(null)->max(null)->units(null)->integer(false)->toData()['operators'][0]['value']);
        }
        foreach ([NumberFilter::make('amount')->min(INF), NumberFilter::make('amount')->max(NAN), NumberFilter::make('amount')->min(5)->max(4), NumberFilter::make('amount')->integer()->min(0.1)->max(0.9), NumberFilter::make('amount')->min(0.1)->max(0.9)->integer()] as $invalid) {
            foreach (['toData', 'validationRules'] as $method) {
                try {
                    $invalid->$method(Operator::IS);
                    $this->fail('Invalid configuration accepted');
                } catch (InvalidArgumentException $error) {
                    $this->assertStringContainsString('amount', $error->getMessage());
                }
            }
        }
        foreach ([[], [Operator::IS, Operator::IS], [Operator::CONTAINS], [Operator::BETWEEN]] as $operators) {
            try {
                NumberFilter::make('amount')->operators($operators);
                $this->fail('Invalid operators accepted');
            } catch (InvalidArgumentException $error) {
                $this->assertStringContainsString('amount', $error->getMessage());
            }
        }
        $this->expectException(InvalidArgumentException::class);
        NumberFilter::make('amount')->quickFilter()->toData();
    }

    public function test_validation_keeps_numeric_values_and_inclusive_float_bounds_without_rounding(): void
    {
        foreach ([false, true] as $integer) {
            $filter = NumberFilter::make('amount')->integer($integer)->label('Amount');
            $type = $integer ? 'integer' : 'float';
            foreach ([-9007199254740991, 9007199254740991, 0, -2, 1.0] as $value) {
                $this->assertSame($value, $filter->validate(['type' => $type, 'value' => $value], Operator::IS));
            }
            foreach ([-9007199254740992, 9007199254740992, ...($integer ? [1.0000000000000002, 10000000000000.5] : [])] as $value) {
                $this->invalid($filter, $type, $value);
            }
        }
        foreach ([10000000000000.5, -10000000000000.5, 1.23456789012345] as $bound) {
            $filter = NumberFilter::make('amount')->min($bound)->max($bound);
            $this->assertSame($bound, $filter->validate(['type' => 'float', 'value' => $bound], Operator::IS));
            $this->invalid($filter, 'float', $bound - 0.1);
            $this->invalid($filter, 'float', $bound + 0.1);
        }
        $this->assertSame(0, NumberFilter::make('amount')->integer()->min(0)->max(0)->validate(['type' => 'integer', 'value' => 0], Operator::IS));
    }

    private function invalid(NumberFilter $filter, string $type, mixed $value): void
    {
        try {
            $filter->validate(['type' => $type, 'value' => $value], Operator::IS);
            $this->fail('Invalid number accepted');
        } catch (ValidationException $error) {
            $this->assertNotEmpty($error->errors()['value']);
        }
    }

    public function test_all_numeric_comparisons_and_callback_are_scoped_with_original_bindings(): void
    {
        Schema::create('number_samples', function (Blueprint $table): void {
            $table->id();
            $table->integer('owner')->default(1);
            $table->double('value')->nullable();
        });
        foreach ([null, -2, 0, 1.3, 2] as $value) {
            DB::table('number_samples')->insert(['value' => $value]);
        }
        DB::table('number_samples')->insert(['owner' => 2, 'value' => 1.3]);
        $model = new class extends Model
        {
            protected $table = 'number_samples';
        };
        $filter = NumberFilter::make('value');
        foreach ([Operator::IS => [3], Operator::IS_NOT => [2, 4, 5], Operator::GREATER_THAN => [4, 5], Operator::GREATER_THAN_OR_EQUAL => [3, 4, 5], Operator::LESS_THAN => [2], Operator::LESS_THAN_OR_EQUAL => [2, 3], Operator::IS_NULL => [1], Operator::IS_NOT_NULL => [2, 3, 4, 5]] as $operator => $expected) {
            $native = in_array($operator, [Operator::IS_NULL, Operator::IS_NOT_NULL], true) ? ['type' => 'empty'] : ['type' => 'float', 'value' => 0];
            $query = $model->newQuery()->where('owner', 1);
            $filter->apply($query, $filter->validate($native, $operator), $operator);
            $this->assertSame($expected, $query->pluck('id')->all(), $operator);
            $this->assertStringContainsString('"number_samples"."value"', $query->toSql());
        }
        $query = $model->newQuery()->where('owner', 1);
        $filter->apply($query, $filter->validate(['type' => 'float', 'value' => 1.3], Operator::IS), Operator::IS);
        $this->assertSame([1, 1.3], $query->getBindings());
        $this->assertSame([4], $query->pluck('id')->all());
        $filter->applyUsing(function ($query, $value, $operator): void {
            $this->assertSame(1.3, $value);
            $this->assertSame(Operator::IS, $operator);
            $query->where('value', 0)->orWhere('value', $value);
        });
        $query = $model->newQuery()->where('owner', 1);
        $filter->apply($query, $filter->validate(['type' => 'float', 'value' => 1.3], Operator::IS), Operator::IS);
        $this->assertSame([3, 4], $query->pluck('id')->all());
    }
}
