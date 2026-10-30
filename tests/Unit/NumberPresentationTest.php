<?php

namespace Laraloop\Tests\Unit;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Laraloop\Details\Entries\NumberEntry;
use Laraloop\Tables\Columns\NumberColumn;
use Laraloop\Tests\TestCase;

class NumberPresentationTest extends TestCase
{
    public function test_both_surfaces_format_finite_numbers_in_the_request_locale(): void
    {
        $model = new class extends Model
        {
            protected $guarded = [];
        };
        foreach (['en' => ['0', '-12.5', '1,234.5', '0.0001', '1.23456'], 'it' => ['0', '-12,5', '1.234,5', '0,0001', '1,23456']] as $locale => $expected) {
            app()->setLocale($locale);
            foreach ([0, -12.5, 1234.5, .0001, '1.23456'] as $i => $value) {
                $model->value = $value;
                $this->assertSame(['text' => $expected[$i]], NumberColumn::make('value')->cellData($model));
                $this->assertSame(['text' => $expected[$i]], NumberEntry::make('value')->content($model));
            }
        }
        foreach ([null, PHP_INT_MAX] as $value) {
            $model->value = $value;
            $text = NumberColumn::make('value')->cellData($model)['text'];
            $value === null ? $this->assertNull($text) : $this->assertNotEmpty($text);
        }
        foreach (['bad', true, INF, NAN] as $value) {
            $model->value = $value;
            foreach ([NumberColumn::make('value'), NumberEntry::make('value')] as $definition) {
                try {
                    $definition instanceof NumberColumn ? $definition->cellData($model) : $definition->content($model);
                    $this->fail('Invalid source accepted');
                } catch (InvalidArgumentException) {
                    $this->addToAssertionCount(1);
                }
            }
        }
    }

    public function test_custom_format_receives_original_cast_value_before_default(): void
    {
        $model = new class extends Model
        {
            protected $guarded = [];

            protected function casts(): array
            {
                return ['value' => 'decimal:3'];
            }
        };
        $model->value = 1.3;
        $formatter = function ($value, $record) use ($model) {
            $this->assertSame('1.300', $value);
            $this->assertSame($model, $record);

            return 'custom';
        };
        $this->assertSame(['text' => 'custom'], NumberColumn::make('value')->formatUsing($formatter)->cellData($model));
        $this->assertSame(['text' => 'custom'], NumberEntry::make('value')->formatUsing($formatter)->content($model));
    }
}
