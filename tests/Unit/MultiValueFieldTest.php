<?php

namespace Laraloop\Tests\Unit;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Laraloop\Forms\Fields\CheckboxList;
use Laraloop\Forms\Fields\MultiSelect;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Tests\TestCase;

class MultiValueFieldTest extends TestCase
{
    public function test_both_types_prepare_only_distinct_known_strings_and_keep_order(): void
    {
        foreach ([MultiSelect::class => 'multi-select', CheckboxList::class => 'checkbox-list'] as $class => $type) {
            $field = $class::make('choices')->options(['0' => 'Zero', 'web' => 'Web']);
            $this->assertSame($type, $field->type());
            $this->assertSame([['value' => '0', 'label' => 'Zero'], ['value' => 'web', 'label' => 'Web']], $field->toData()->props['options']);
            $this->assertSame([], $field->prepareValue(null));
            foreach ([[], ['0'], ['web', '0']] as $value) {
                $this->assertSame($value, $field->prepareValue($value));
            }
            foreach (['web', false, ['key' => 'web'], [1 => 'web'], [0], [true], [['web']], ['web', 'web'], ['unknown']] as $value) {
                try {
                    $field->prepareValue($value);
                    $this->fail('Incompatible persisted value accepted');
                } catch (InvalidArgumentException $error) {
                    $this->assertStringContainsString('choices', $error->getMessage());
                }
            }
        }
    }

    public function test_validation_keeps_errors_on_the_field_and_supports_application_rules(): void
    {
        $context = new FormContext('action');
        foreach ([MultiSelect::class, CheckboxList::class] as $class) {
            $field = $class::make('choices')->label('Choices')->options(['0' => 'Zero', 'web' => 'Web', 'mail' => 'Mail']);
            $form = Form::make()->schema([$field]);
            foreach ([[], ['0'], ['mail', '0']] as $value) {
                $this->assertSame(['choices' => $value], $form->validate($context, ['choices' => $value]));
            }
            foreach ([null, 'web', false, ['key' => 'web'], [1 => 'web'], [0], [true], [['web']], ['web', 'web'], ['unknown']] as $value) {
                $this->assertInvalid($form, $context, $value);
            }
            $field->rules(['required', 'min:2', 'max:2']);
            foreach ([[], ['web'], ['web', '0', 'mail']] as $value) {
                $this->assertInvalid($form, $context, $value);
            }
            $this->assertSame(['choices' => ['web', '0']], $form->validate($context, ['choices' => ['web', '0']]));
            $field->rules(['nullable']);
            $this->assertSame(['choices' => null], $form->validate($context, ['choices' => null]));
        }
    }

    public function test_fill_does_not_invent_missing_or_nonparticipating_values(): void
    {
        $record = new class extends Model
        {
            protected $guarded = [];

            protected $casts = ['choices' => 'array'];
        };
        $record->choices = ['web'];
        $context = new FormContext('edit', $record);
        $field = MultiSelect::make('choices')->options(['web' => 'Web']);
        $form = Form::make()->schema([$field]);
        $form->fill($context, $form->validate($context, []));
        $this->assertSame(['web'], $record->choices);
        $field->onlyOnCreate();
        $form->fill($context, $form->validate($context, ['choices' => []]));
        $this->assertSame(['web'], $record->choices);
        $form = Form::make()->schema([CheckboxList::make('choices')->options(['web' => 'Web'])->rules(['nullable'])]);
        $form->fill($context, $form->validate($context, ['choices' => []]));
        $this->assertSame([], $record->choices);
        $form->fill($context, $form->validate($context, ['choices' => null]));
        $this->assertNull($record->choices);
        $this->assertSame([], $form->toData($context)->values['choices']);
    }

    private function assertInvalid(Form $form, FormContext $context, mixed $value): void
    {
        try {
            $form->validate($context, ['choices' => $value]);
            $this->fail('Malformed list accepted');
        } catch (ValidationException $error) {
            $this->assertSame(['choices'], array_keys($error->errors()));
            $this->assertNotEmpty($error->errors()['choices'][0]);
        }
    }
}
