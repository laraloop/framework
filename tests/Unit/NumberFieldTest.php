<?php

namespace Laraloop\Tests\Unit;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Laraloop\Forms\Fields\Number;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class NumberFieldTest extends TestCase
{
    public function test_initial_values_and_numeric_casts_are_prepared_without_locale_parsing(): void
    {
        $field = Number::make('value');
        foreach ([null, 0, -12, 1.3, '1.300', '-2', '0'] as $value) {
            $this->assertSame($value === null ? null : $value + 0, $field->prepareValue($value));
        }
        $model = new class extends Model
        {
            protected $guarded = [];

            protected function casts(): array
            {
                return ['value' => 'decimal:3'];
            }
        };
        $model->value = 1.3;
        $this->assertSame('1.300', $model->value);
        $this->assertSame(1.3, $field->resolve($model));
        foreach ([true, false, [], new \stdClass, 'foo', '1,3', INF, NAN, '1e999', 9007199254740992] as $value) {
            try {
                $field->prepareValue($value);
                $this->fail('Invalid initial number accepted');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_rules_apply_in_all_form_contexts_and_step_does_not_validate_multiples(): void
    {
        foreach (['create', 'edit', 'action'] as $operation) {
            $record = new class extends Model
            {
                protected $guarded = [];
            };
            $context = new FormContext($operation, $record);
            $form = Form::make()->schema([Number::make('quantity')->integer()->min(0)->rules(['required']), Number::make('rating')->min(0)->max(5)->step(.5)->rules(['nullable'])]);
            foreach ([0, 2] as $quantity) {
                $data = $form->validate($context, ['quantity' => $quantity, 'rating' => 1.3]);
                $form->fill($context, $data);
                $this->assertSame($quantity, $record->quantity);
                $this->assertSame(1.3, $record->rating);
            }
            $this->assertNull($form->validate($context, ['quantity' => '2', 'rating' => null])['rating']);
            foreach ([null, 1.3, -1, 'bad', true, INF, NAN, 9007199254740992] as $bad) {
                try {
                    $form->validate($context, ['quantity' => $bad]);
                    $this->fail('Invalid input accepted');
                } catch (ValidationException $e) {
                    $this->assertArrayHasKey('quantity', $e->errors());
                }
            }
            $this->assertCount($operation === 'edit' ? 1 : 0, Form::make()->schema([Number::make('only')->onlyOnEdit()])->fields($context));
        }
        $finite = Form::make()->schema([Number::make('value')->rules(['nullable'])]);
        foreach ([NAN, INF, -INF, '1e999', 9007199254740992, -9007199254740992] as $value) {
            try {
                $finite->validate(new FormContext('create', $record), ['value' => $value]);
                $this->fail('Nonfinite or unsafe number accepted');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('value', $e->errors());
            }
        }
        $form = Form::make()->schema([Number::make('value')->step(.5)->rules(['multiple_of:0.5'])]);
        $this->expectException(ValidationException::class);
        $form->validate(new FormContext('action'), ['value' => 1.3]);
    }

    public function test_integer_checks_the_original_float_without_truncating_it(): void
    {
        $form = Form::make()->schema([Number::make('value')->integer()->rules(['required'])]);
        $context = new FormContext('action');
        foreach ([10000000000000.5, -10000000000000.5, 1.5, '10000000000000.5', '1.0', '1e3', '01'] as $value) {
            try {
                $form->validate($context, ['value' => $value]);
                $this->fail('Fractional or non-integer input accepted');
            } catch (ValidationException $exception) {
                $this->assertSame([__('validation.integer', ['attribute' => 'value'])], $exception->errors()['value']);
            }
        }
        foreach ([0, 0.0, '0', -2, 100000000000001.0, -100000000000001.0, 9007199254740991.0, -9007199254740991.0, '9007199254740991'] as $value) {
            $this->assertSame(['value' => $value], $form->validate($context, ['value' => $value]));
        }
    }

    #[DataProvider('largeBounds')]
    public function test_bounds_compare_numeric_values_without_rounding_through_strings(string $rule, int|float $bound, int|float $outside, array $allowed, string $messageBound): void
    {
        $form = Form::make()->schema([Number::make('value')->{$rule}($bound)]);
        $context = new FormContext('action');
        foreach ($allowed as $value) {
            $this->assertSame(['value' => $value], $form->validate($context, ['value' => $value]));
        }
        // Numeric strings and JSON numbers must agree at the same representable boundary.
        foreach ([$outside, json_encode($outside, JSON_THROW_ON_ERROR)] as $value) {
            try {
                $form->validate($context, ['value' => $value]);
                $this->fail('Out-of-bound number accepted');
            } catch (ValidationException $exception) {
                $this->assertSame([__('validation.'.$rule.'.numeric', ['attribute' => 'value', $rule => $messageBound])], $exception->errors()['value']);
            }
        }
    }

    public static function largeBounds(): array
    {
        return [
            'fractional minimum' => ['min', 12345678901234.5, 12345678901234, [12345678901234.5, '12345678901234.5', 12345678901235], '12345678901234.5'],
            'integral float maximum' => ['max', 100000000000001.0, 100000000000001.5, [100000000000001, 100000000000001.0, '100000000000001'], '100000000000001'],
            'integer maximum with fractional input' => ['max', 10000000000000, 10000000000000.5, [10000000000000, 10000000000000.0, '10000000000000'], '10000000000000'],
            'negative fractional maximum' => ['max', -12345678901234.5, -12345678901234, [-12345678901234.5, '-12345678901234.5', -12345678901235], '-12345678901234.5'],
        ];
    }

    public function test_configuration_is_checked_after_fluent_composition_for_props_and_rules(): void
    {
        foreach ([
            fn () => Number::make('test')->min(5)->max(2),
            fn () => Number::make('test')->max(2)->min(5),
            fn () => Number::make('test')->integer()->min(.2)->max(.8),
            fn () => Number::make('test')->min(NAN),
            fn () => Number::make('test')->max(INF),
        ] as $make) {
            foreach (['toData', 'validationRules'] as $method) {
                try {
                    $make()->{$method}();
                    $this->fail('Invalid configuration accepted');
                } catch (InvalidArgumentException $e) {
                    $this->assertStringContainsString('test', $e->getMessage());
                }
            }
        }
        foreach ([0, -1, INF, NAN] as $step) {
            try {
                Number::make('test')->step($step);
                $this->fail('Invalid step');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
        $props = (array) Number::make('test')->min(5)->max(2)->min(null)->max(null)->integer(false)->toData()->toArray()['props'];
        $this->assertSame(['isIntegerOnly' => false, 'min' => null, 'max' => null, 'step' => 1], $props);
    }
}
