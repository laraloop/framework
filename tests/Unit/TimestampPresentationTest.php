<?php

namespace Laraloop\Tests\Unit;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Laraloop\Details\Entries\TimestampEntry;
use Laraloop\Tables\Columns\TimestampColumn;
use Laraloop\Tests\TestCase;

class TimestampPresentationTest extends TestCase
{
    public function test_instants_milliseconds_and_mutability_are_preserved(): void
    {
        config(['app.timezone' => 'Europe/Zurich']);
        $record = new class extends Model {};
        $mutable = CarbonImmutable::parse('2026-11-03T10:07:45.123456-05:00')->toMutable();
        $before = $mutable->format('Y-m-d H:i:s.uP');
        foreach ([TimestampColumn::class, TimestampEntry::class] as $class) {
            $surface = $class::make('value');
            foreach ([
                [null, null], [$mutable, '2026-11-03T10:07:45.123-05:00'],
                ['2026-11-03 16:07:45.123456', '2026-11-03T16:07:45.123+01:00'],
                ['2026-11-03T15:07:45.123Z', '2026-11-03T15:07:45.123+00:00'],
                ['0001-01-01T00:00:00Z', '0001-01-01T00:00:00.000+00:00'],
                ['9999-12-31T23:59:59Z', '9999-12-31T23:59:59.000+00:00'],
            ] as [$value, $expected]) {
                $record->value = $value;
                $content = $surface instanceof TimestampColumn ? $surface->cellData($record) : $surface->content($record);
                $this->assertSame(['datetime' => $expected], $content);
            }
            $data = $surface instanceof TimestampColumn ? $surface->toData() : $surface->toData($record);
            $this->assertSame(['format' => 'auto', 'hasTooltip' => true, 'isLive' => false, 'autoThreshold' => 604800], $data->props);
            foreach (['relative', 'relative_short', 'auto', 'date', 'date_long', 'date_weekday', 'date_time', 'time', 'system_date', 'system_date_time', 'system_time', 'unix_seconds'] as $format) {
                $surface->format($format)->hasTooltip(false)->isLive()->autoThreshold(0);
                $data = $surface instanceof TimestampColumn ? $surface->toData() : $surface->toData($record);
                $this->assertSame(['format' => $format, 'hasTooltip' => false, 'isLive' => true, 'autoThreshold' => 0], $data->props);
            }
        }
        $this->assertSame($before, $mutable->format('Y-m-d H:i:s.uP'));
        $this->assertSame(CarbonImmutable::parse('2026-11-03T15:07:45.123Z')->valueOf(), $mutable->valueOf());
    }

    public function test_invalid_inputs_and_configuration_fail_explicitly(): void
    {
        $record = new class extends Model {};
        foreach ([123, '2026-11-03', 'tomorrow', '2026-02-30 10:00:00', '0000-01-01T00:00:00Z', '10000-01-01T00:00:00Z', false, []] as $value) {
            $record->value = $value;
            try {
                TimestampColumn::make('value')->cellData($record);
                $this->fail('Invalid temporal value accepted');
            } catch (InvalidArgumentException $error) {
                $this->assertNotEmpty($error->getMessage());
            }
        }
        foreach (['format' => 'unknown', 'autoThreshold' => -1] as $method => $value) {
            try {
                TimestampEntry::make('value')->{$method}($value);
                $this->fail('Invalid setting accepted');
            } catch (InvalidArgumentException $error) {
                $this->assertStringContainsString('value', $error->getMessage());
            }
        }
    }
}
