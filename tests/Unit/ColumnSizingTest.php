<?php

namespace Laraloop\Tests\Unit;

use InvalidArgumentException;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tests\TestCase;

class ColumnSizingTest extends TestCase
{
    public function test_optional_widths_reset_independently_and_defaults_are_omitted(): void
    {
        $column = TextColumn::make('title');
        $data = $column->toData()->toArray();
        $this->assertArrayNotHasKey('width', $data);
        $this->assertArrayNotHasKey('minWidth', $data);
        $this->assertSame(120, $column->minWidth(120)->toData()->toArray()['minWidth']);
        $this->assertSame(240, $column->width(240)->toData()->toArray()['width']);
        $this->assertArrayNotHasKey('minWidth', $column->minWidth(null)->toData()->toArray());
        $this->assertSame(240, $column->toData()->width);
        $this->assertEquals($data, $column->width(null)->toData()->toArray());
    }

    public function test_configuration_is_checked_after_composition(): void
    {
        foreach (['width', 'minWidth'] as $method) {
            foreach ([0, -1] as $value) {
                try {
                    TextColumn::make('title')->{$method}($value);
                    $this->fail('Invalid size accepted');
                } catch (InvalidArgumentException $error) {
                    $this->assertStringContainsString('title', $error->getMessage());
                }
            }
        }
        foreach ([TextColumn::make('title')->width(100)->minWidth(200), TextColumn::make('title')->minWidth(200)->width(100)] as $column) {
            try {
                $column->toData();
                $this->fail('Invalid final combination accepted');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
            $this->assertSame(300, $column->width(300)->toData()->width);
        }
        $this->assertSame(100, TextColumn::make('title')->width(100)->minWidth(100)->toData()->minWidth);
    }
}
