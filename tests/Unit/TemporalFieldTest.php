<?php

namespace Laraloop\Tests\Unit;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Laraloop\Forms\Fields\Date;
use Laraloop\Forms\Fields\DateTime;
use Laraloop\Forms\Fields\Field;
use Laraloop\Forms\Fields\Time;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Tests\TestCase;

class TemporalFieldTest extends TestCase
{
    public function test_preparation_copies_instants_and_keeps_complete_local_values(): void
    {
        config(['app.timezone' => 'UTC']);
        $date = CarbonImmutable::parse('2026-11-03T23:07:45.123456Z')->toMutable();
        $field = DateTime::make('value')->timezone('Europe/Zurich')->hasSeconds(false);
        $this->assertSame('2026-11-04T00:07:45', $field->prepareValue($date));
        $this->assertSame('Z', $date->timezoneName);
        $this->assertSame('2026-11-04T00:07:45', $field->prepareValue('2026-11-03 23:07:45.123456'));
        $this->assertSame('2026-11-04T00:07:45', $field->prepareValue('2026-11-04T01:07:45+02:00'));
        $this->assertSame('23:07:45', Time::make('value')->prepareValue($date));
        $this->assertSame('00:00:00', Time::make('value')->prepareValue('00:00'));
        $this->assertSame('10:07:45', Time::make('value')->hasSeconds(false)->prepareValue('10:07:45.123456'));
        foreach ([$field, Time::make('value'), Date::make('value')] as $control) {
            $this->assertNull($control->prepareValue(null));
        }
        config(['app.timezone' => 'America/New_York']);
        $this->assertSame('2026-11-04T05:07:45', $field->prepareValue('2026-11-03 23:07:45'));
    }

    public function test_input_grammar_calendar_dst_and_local_inclusive_limits(): void
    {
        $date = Date::make('value')->min('2026-01-01')->max('2026-12-31');
        $datetime = DateTime::make('value')->timezone('Europe/Zurich')->min('2026-01-01T00:00')->max('2026-12-31T23:59:59');
        $time = Time::make('value')->min('08:00')->max('20:00')->increment(15);
        foreach ([$date, $datetime, $time] as $field) {
            foreach ([true, 0, 1234567890, [], ['10:00'], 'tomorrow', ''] as $value) {
                // Empty string is ignored by Laravel optional rules; required owns emptiness.
                $this->assertInvalid($field->rules(['required']), $value);
            }
            $field->rules(['nullable']);
            $this->assertSame(['value' => null], $this->validate($field, null));
        }
        foreach (['2026-01-01', '2026-12-31', '2026-11-03'] as $value) {
            $this->assertSame(['value' => $value], $this->validate($date, $value));
        }
        foreach (['0000-01-01', '2026-02-30', '2025-12-31', '2027-01-01', '2026-1-01', "2026-01-01\n"] as $value) {
            $this->assertInvalid($date, $value);
        }
        foreach (['2026-01-01T00:00', '2026-12-31T23:59:59', '2026-11-03T10:07:45', '2026-10-25T02:30:00'] as $value) {
            $this->assertSame(['value' => $value], $this->validate($datetime, $value));
        }
        foreach (['0000-01-01T00:00', '2026-02-30T10:00', '2026-03-29T02:30:00', '2026-11-03T24:00', '2026-11-03T10:60', '2026-11-03T10:00:60', '2026-11-03T10:00Z', '2026-11-03T10:00:00+01:00', '2026-11-03 10:00:00', '2026-11-03T10:00:00.1', '2025-12-31T23:59:59'] as $value) {
            $this->assertInvalid($datetime, $value);
        }
        foreach (['08:00', '20:00:00', '10:07:45'] as $value) {
            $this->assertSame(['value' => $value], $this->validate($time, $value));
        }
        foreach (['07:59:59', '20:00:01', '24:00', '08:60', '08:00:60', '8:00', '08:00Z', '08:00:00.1', '2026-11-03T08:00'] as $value) {
            $this->assertInvalid($time, $value);
        }
        $this->assertSame(['value' => '00:00'], $this->validate($time->min(null)->max(null), '00:00'));
        $this->assertSame(['value' => '0001-01-01T00:00'], $this->validate($datetime->min(null)->max(null)->timezone('UTC'), '0001-01-01T00:00'));
    }

    public function test_timezone_conversion_outside_the_calendar_domain_is_rejected_before_eloquent_fill(): void
    {
        foreach ([
            ['UTC', 'America/New_York', '9999-12-31T23:59:59'],
            ['UTC', 'Europe/Zurich', '0001-01-01T00:00:00'],
            ['Europe/Zurich', 'UTC', '9999-12-31T23:59:59'],
            ['America/New_York', 'UTC', '0001-01-01T00:00:00'],
        ] as [$appTimezone, $fieldTimezone, $input]) {
            config(['app.timezone' => $appTimezone]);
            $record = new class extends Model
            {
                protected $casts = ['value' => 'immutable_datetime'];
            };
            $record->setRawAttributes(['value' => '2026-11-03 10:07:45'], true);
            $field = DateTime::make('value')->timezone($fieldTimezone);
            $form = Form::make()->schema([$field]);
            $context = new FormContext('edit', $record);
            try {
                $form->fill($context, $form->validate($context, ['value' => $input]));
                $this->fail('Converted date-time outside the domain accepted');
            } catch (ValidationException $error) {
                $this->assertSame(['value'], array_keys($error->errors()));
            }
            $this->assertSame('2026-11-03 10:07:45', $record->getAttributes()['value']);
            $this->assertFalse($record->isDirty());

            foreach (['0001-01-02T12:00:00', '9999-12-30T12:00:00'] as $valid) {
                $form->fill($context, $form->validate($context, ['value' => $valid]));
                $this->assertSame($valid, $field->prepareValue($record->getAttributes()['value']));
            }
        }
    }

    public function test_configuration_is_checked_in_serialization_and_direct_validation_independent_of_setter_order(): void
    {
        $valid = DateTime::make('value')->max('2026-01-01T10:00')->min('2026-01-01T10:00:00')->timezone('Europe/Zurich')->hourFormat('24h')->timeIncrement(15)->timeOptionInterval(30);
        $this->assertSame('2026-01-01T10:00:00', $valid->toData()->props['min']);
        $this->assertSame($valid->toData()->props['min'], $valid->toData()->props['max']);
        $this->assertSame(['value' => '2026-01-01T10:00'], $this->validate($valid, '2026-01-01T10:00'));
        $this->assertSame('adaptive-native', Date::make('value')->toData()->props['presentation']);
        $this->assertTrue(DateTime::make('value')->toData()->props['hasSeconds']);
        $this->assertTrue(Time::make('value')->toData()->props['hasSeconds']);
        $this->assertNull($valid->timeOptionInterval(null)->toData()->props['timeOptionInterval']);
        foreach ([
            Date::make('value')->presentation('text-input'),
            Date::make('value')->min('2026-02-30'),
            Date::make('value')->min('2026-02-01')->max('2026-01-01'),
            DateTime::make('value')->timezone('invalid'),
            DateTime::make('value')->timezone(''),
            DateTime::make('value')->presentation('anything'),
            DateTime::make('value')->hourFormat('25h'),
            DateTime::make('value')->timeIncrement(2),
            DateTime::make('value')->timeOptionInterval(1),
            DateTime::make('value')->timezone('Europe/Zurich')->min('2026-03-29T02:30'),
            Time::make('value')->increment(0),
            Time::make('value')->min('20:00')->max('08:00'),
            Time::make('value')->max('20:00:60'),
            Time::make('value')->hourFormat('AM'),
        ] as $field) {
            foreach ([fn () => $field->toData(), fn () => $this->validate($field, null)] as $operation) {
                try {
                    $operation();
                    $this->fail('Invalid configuration accepted');
                } catch (InvalidArgumentException $error) {
                    $this->assertNotEmpty($error->getMessage());
                }
            }
        }
        foreach (['popover', 'bottom-sheet', 'native', 'adaptive-bottom-sheet', 'adaptive-native', 'text-input'] as $presentation) {
            $this->assertSame($presentation, Time::make('value')->presentation($presentation)->toData()->props['presentation']);
        }
        config(['app.timezone' => 'Europe/Zurich']);
        $this->assertSame('Europe/Zurich', $valid->timezone(null)->min(null)->max(null)->toData()->props['timezone']);
    }

    public function test_fill_preserves_unchanged_precision_and_both_repeated_instants_but_applies_real_changes(): void
    {
        config(['app.timezone' => 'UTC']);
        foreach (['2026-10-25 00:30:45.123456', '2026-10-25 01:30:45.654321'] as $raw) {
            $record = new class extends Model
            {
                protected $casts = ['value' => 'immutable_datetime'];

                protected $dateFormat = 'Y-m-d H:i:s.u';
            };
            $record->setRawAttributes(['value' => $raw], true);
            $field = DateTime::make('value')->timezone('Europe/Zurich')->hasSeconds(false)->rules(['nullable']);
            $form = Form::make()->schema([$field]);
            $context = new FormContext('edit', $record);
            $form->fill($context, $form->validate($context, []));
            $this->assertSame($raw, $record->getAttributes()['value']);
            $prepared = $form->toData($context)->values['value'];
            $this->assertSame('2026-10-25T02:30:45', $prepared);
            $form->fill($context, $form->validate($context, ['value' => $prepared]));
            $this->assertFalse($record->isDirty('value'));
            $this->assertSame($raw, $record->getAttributes()['value']);
            $form->fill($context, $form->validate($context, ['value' => '2026-10-25T02:31']));
            $expected = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', '2026-10-25T02:31', 'Europe/Zurich')->utc();
            $this->assertTrue($expected->equalTo($record->value));
            $this->assertSame('00.000000', $record->value->format('s.u'));
            $form->fill($context, $form->validate($context, ['value' => null]));
            $this->assertNull($record->value);
        }
        $record = new class extends Model {};
        $record->setRawAttributes(['value' => '10:07:45.123456'], true);
        $field = Time::make('value')->hasSeconds(false);
        $field->fill($record, '10:07:45');
        $this->assertSame('10:07:45.123456', $record->value);
        $field->fill($record, '10:08');
        $this->assertSame('10:08:00', $record->value);
        $record->setRawAttributes(['value' => '10:08:00.123456'], true);
        $field->fill($record, '10:08');
        $this->assertSame('10:08:00.123456', $record->value);
    }

    public function test_changed_datetime_uses_application_timezone_and_eloquent_mutator(): void
    {
        config(['app.timezone' => 'America/New_York']);
        $record = new class extends Model
        {
            public function setValueAttribute(mixed $value): void
            {
                $this->attributes['value'] = $value;
            }
        };
        DateTime::make('value')->timezone('Europe/Zurich')->fill($record, '2026-11-04T00:07');
        $this->assertInstanceOf(CarbonImmutable::class, $record->value);
        $this->assertSame('2026-11-03T18:07:00-05:00', $record->value->format('c'));
        $this->assertSame('America/New_York', $record->value->timezoneName);
        DateTime::make('value')->fill($record, null);
        $this->assertNull($record->value);
    }

    public function test_incompatible_persisted_values_are_not_silently_cleared(): void
    {
        foreach ([DateTime::make('value'), Time::make('value')] as $field) {
            foreach ([false, [], 0, 'tomorrow', '2026-02-30 09:00:00', '24:00:00'] as $value) {
                try {
                    $field->prepareValue($value);
                    $this->fail('Invalid persisted value accepted');
                } catch (InvalidArgumentException $error) {
                    $this->assertNotEmpty($error->getMessage());
                }
            }
        }
    }

    private function validate(Field $field, mixed $value): array
    {
        return Form::make()->schema([$field])->validate(new FormContext('action'), ['value' => $value]);
    }

    private function assertInvalid(Field $field, mixed $value): void
    {
        try {
            $this->validate($field, $value);
            $this->fail('Invalid temporal input accepted: '.json_encode($value));
        } catch (ValidationException $error) {
            $this->assertSame(['value'], array_keys($error->errors()));
        }
    }
}
