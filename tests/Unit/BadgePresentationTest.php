<?php

namespace Laraloop\Tests\Unit;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Laraloop\Details\Entries\BadgeEntry;
use Laraloop\Tables\Columns\BadgeColumn;
use Laraloop\Tests\TestCase;

class BadgePresentationTest extends TestCase
{
    public function test_mapping_callbacks_and_formatter_priority_on_both_surfaces(): void
    {
        $record = new class extends Model {};
        foreach ([BadgeColumn::class, BadgeEntry::class] as $class) {
            $surface = $class::make('value')->options(['0' => 'Zero', 'draft' => 'Draft']);
            $content = fn () => $surface instanceof BadgeColumn ? $surface->cellData($record) : $surface->content($record);
            foreach ([null, 'draft', '0', 'unknown', 12, false, '<b>Text</b>', new class implements \Stringable
            {
                public function __toString(): string
                {
                    return 'stringable';
                }
            }] as $value) {
                $record->value = $value;
                $text = $value === null ? null : (['draft' => 'Draft', '0' => 'Zero'][(string) $value] ?? (string) $value);
                $this->assertSame(['text' => $text, 'variant' => 'neutral', 'icon' => null], $content());
            }
            $record->value = 'draft';
            $surface->variant(function ($value, $model) use ($record) {
                $this->assertSame('draft', $value);
                $this->assertSame($record, $model);

                return 'host:custom';
            })
                ->icon(fn ($value, $model) => $value === 'draft' && $model === $record ? 'laraloop:view' : null);
            $this->assertSame(['text' => 'Draft', 'variant' => 'host:custom', 'icon' => 'laraloop:view'], $content());
            $surface->variant('neutral')->icon(fn () => null)->formatUsing(fn ($value, $model) => $model === $record ? 'Formatted' : null);
            $record->value = null;
            $this->assertSame('Formatted', $content()['text']);
            $surface->formatUsing(fn () => null);
            $record->value = 'draft';
            $this->assertNull($content()['text']);
            $record->value = ['raw'];
            $surface->formatUsing(fn ($value) => $value[0]);
            $this->assertSame('raw', $content()['text']);
        }
    }

    public function test_invalid_raw_values_and_resolvers_are_explicit_errors(): void
    {
        $record = new class extends Model {};
        foreach ([BadgeColumn::make('value'), BadgeEntry::make('value')] as $surface) {
            foreach ([[], new \stdClass] as $value) {
                $record->value = $value;
                try {
                    $surface instanceof BadgeColumn ? $surface->cellData($record) : $surface->content($record);
                    $this->fail('Invalid text accepted');
                } catch (InvalidArgumentException $error) {
                    $this->assertStringContainsString('value', $error->getMessage());
                }
            }
        }
        $record->value = 'ok';
        foreach ([BadgeColumn::make('value')->variant(' '), BadgeColumn::make('value')->variant(fn () => false), BadgeColumn::make('value')->icon(fn () => []), BadgeColumn::make('value')->icon('')] as $surface) {
            try {
                $surface->cellData($record);
                $this->fail('Invalid configuration accepted');
            } catch (InvalidArgumentException $error) {
                $this->assertStringContainsString('value', $error->getMessage());
            }
        }
    }
}
