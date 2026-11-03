<?php

namespace Laraloop\Tests\Unit;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Laraloop\Details\Entries\DateTimeEntry;
use Laraloop\Details\Entries\TimeEntry;
use Laraloop\Tables\Columns\DateTimeColumn;
use Laraloop\Tables\Columns\TimeColumn;
use Laraloop\Tests\TestCase;

class TemporalPresentationTest extends TestCase
{
    public function test_datetime_reading_preserves_instant_localizes_text_and_leaves_model_untouched(): void
    {
        $record = new class extends Model {};
        $original = CarbonImmutable::parse('2026-11-03T23:07:45Z')->toMutable();
        $record->value = $original;
        $expected = ['text' => '4 November 2026, 00:07:45', 'datetime' => '2026-11-04T00:07:45+01:00'];
        $column = DateTimeColumn::make('value')->timezone('Europe/Zurich');
        $entry = DateTimeEntry::make('value')->timezone('Europe/Zurich');
        $this->assertSame($expected, $column->cellData($record));
        $this->assertSame($expected, $entry->content($record));
        $this->assertSame('23:07:45', $original->format('H:i:s'));
        app()->setLocale('it');
        $this->assertSame('4 novembre 2026, 00:07:45', $entry->content($record)['text']);
        $this->assertSame('2026-11-03T23:07:45+00:00', DateTimeEntry::make('value')->content($record)['datetime']);
        foreach ([$column, $entry] as $surface) {
            $surface->formatUsing(function ($value, $model) use ($original, $record): string {
                $this->assertSame($original, $value);
                $this->assertSame($record, $model);

                return 'Custom';
            });
            $result = $surface instanceof DateTimeColumn ? $surface->cellData($record) : $surface->content($record);
            $this->assertSame(['text' => 'Custom', 'datetime' => $expected['datetime']], $result);
        }
    }

    public function test_time_has_no_timezone_or_date_and_null_keeps_placeholder_contract(): void
    {
        $record = new class extends Model {};
        foreach ([null, '00:00:00', '10:07:45.123456', CarbonImmutable::parse('2026-11-03T18:07:45-05:00')] as $value) {
            $record->value = $value;
            $expected = $value === null ? null : ($value instanceof CarbonImmutable ? '18:07:45' : substr($value, 0, 8));
            foreach ([TimeColumn::make('value'), TimeEntry::make('value')] as $surface) {
                $result = $surface instanceof TimeColumn ? $surface->cellData($record) : $surface->content($record);
                $this->assertSame(['text' => $expected, 'datetime' => $expected], $result);
            }
        }
        $record->value = null;
        $this->assertSame(['text' => null, 'datetime' => null], DateTimeColumn::make('value')->cellData($record));
        $this->assertSame(['text' => null, 'datetime' => null], DateTimeEntry::make('value')->content($record));
    }

    public function test_invalid_model_values_are_developer_errors_even_with_custom_text(): void
    {
        $record = new class extends Model {};
        $record->value = 'not temporal';
        foreach ([DateTimeColumn::make('value'), TimeColumn::make('value'), DateTimeEntry::make('value'), TimeEntry::make('value')] as $surface) {
            $surface->formatUsing(fn () => 'Masked');
            try {
                method_exists($surface, 'cellData') ? $surface->cellData($record) : $surface->content($record);
                $this->fail('Incompatible value accepted');
            } catch (InvalidArgumentException $error) {
                $this->assertNotEmpty($error->getMessage());
            }
        }
    }
}
