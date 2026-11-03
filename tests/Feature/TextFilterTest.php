<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Laraloop\Tables\Filters\Operator;
use Laraloop\Tables\Filters\TextFilter;
use Laraloop\Tests\TestCase;

class TextFilterTest extends TestCase
{
    private function sampleQuery(): Builder
    {
        return (new class extends Model
        {
            protected $table = 'text_samples';
        })->newQuery()->where('owner', 1);
    }

    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('text_samples', function (Blueprint $table): void {
            $table->id();
            $table->integer('owner')->default(1);
            $table->string('value')->nullable();
        });
        foreach ([null, 'alpha', 'alpha beta', 'beta alpha', 'beta', "100%_! O'Reilly", '100xx! OReilly', ' spaced '] as $value) {
            DB::table('text_samples')->insert(['value' => $value]);
        }
        DB::table('text_samples')->insert(['owner' => 2, 'value' => 'alpha']);
    }

    public function test_all_comparisons_remain_scoped_and_negations_exclude_null(): void
    {
        foreach ([Operator::CONTAINS => [2, 3, 4], Operator::NOT_CONTAINS => [5, 6, 7, 8], Operator::IS => [2], Operator::IS_NOT => [3, 4, 5, 6, 7, 8], Operator::STARTS_WITH => [2, 3], Operator::ENDS_WITH => [2, 4], Operator::IS_NULL => [1], Operator::IS_NOT_NULL => [2, 3, 4, 5, 6, 7, 8]] as $operator => $expected) {
            $filter = TextFilter::make('value')->operators([$operator]);
            $native = ['type' => $filter->toData()['operators'][0]['value']['type']];
            if ($native['type'] === 'string') {
                $native['value'] = 'alpha';
            }
            $query = $this->sampleQuery();
            $filter->apply($query, $filter->validate($native, $operator), $operator);
            $this->assertSame($expected, $query->orderBy('id')->pluck('id')->all(), $operator);
            $this->assertStringContainsString('"text_samples"."value"', $query->toSql());
        }
    }

    public function test_like_escapes_wildcards_escape_character_and_quotes_using_bindings(): void
    {
        foreach ([Operator::CONTAINS => "%100!%!_!! O'Reilly%", Operator::STARTS_WITH => "100!%!_!! O'Reilly%", Operator::ENDS_WITH => "%100!%!_!! O'Reilly"] as $operator => $binding) {
            $filter = TextFilter::make('value');
            $query = $this->sampleQuery();
            $filter->apply($query, "100%_! O'Reilly", $operator);
            $this->assertSame([6], $query->pluck('id')->all());
            $this->assertSame([1, $binding], $query->getBindings());
            $this->assertStringNotContainsString("O'Reilly", $query->toSql());
        }
        $query = $this->sampleQuery();
        TextFilter::make('value')->apply($query, '%_!', Operator::NOT_CONTAINS);
        $this->assertSame([2, 3, 4, 5, 7, 8], $query->pluck('id')->all());
    }

    public function test_defaults_validation_and_unmodified_callback_value(): void
    {
        $filter = TextFilter::make('value');
        $this->assertSame([Operator::CONTAINS], $filter->getOperators());
        $this->assertSame(['type' => 'string'], $filter->toData()['operators'][0]['value']);
        $this->assertSame(Operator::ENDS_WITH, $filter->operators([Operator::ENDS_WITH, Operator::IS])->toData()['defaultOperator']);
        foreach (['', '  ', null, 0, false, []] as $value) {
            try {
                $filter->validate(['type' => 'string', 'value' => $value], Operator::IS);
                $this->fail('Invalid text accepted');
            } catch (ValidationException $error) {
                $this->assertNotEmpty($error->errors());
            }
        }
        $filter->applyUsing(function ($query, $value, $operator): void {
            $this->assertSame(' spaced ', $value);
            $this->assertSame(Operator::IS, $operator);
            $query->where('value', $value)->orWhere('value', 'alpha');
        });
        $query = $this->sampleQuery();
        $filter->apply($query, $filter->validate(['type' => 'string', 'value' => ' spaced '], Operator::IS), Operator::IS);
        $this->assertSame([2, 8], $query->pluck('id')->all());
    }

    public function test_unsupported_operator_lists_and_quick_are_configuration_errors(): void
    {
        foreach ([[], [Operator::IS, Operator::IS], [Operator::BETWEEN], [Operator::GREATER_THAN]] as $operators) {
            try {
                TextFilter::make('value')->operators($operators);
                $this->fail('Invalid operators accepted');
            } catch (InvalidArgumentException $error) {
                $this->assertStringContainsString('value', $error->getMessage());
            }
        }
        $this->expectException(InvalidArgumentException::class);
        TextFilter::make('value')->quickFilter()->toData();
    }
}
