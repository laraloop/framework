<?php

namespace Laraloop\Tests\Unit;

use InvalidArgumentException;
use Laraloop\Details\Entries\BadgeListEntry;
use Laraloop\Tables\Columns\BadgeListColumn;
use Laraloop\Tests\Fixtures\Post;
use Laraloop\Tests\TestCase;

class BadgeListTest extends TestCase
{
    public function test_column_and_entry_map_independently_without_losing_items(): void
    {
        foreach ([BadgeListColumn::class => 'cellData', BadgeListEntry::class => 'content'] as $class => $method) {
            $component = $class::make('choices');
            $record = new Post;
            $record->choices = ['web', '0', 'mail', '<unknown>'];
            $this->assertSame(['items' => $record->choices], $component->{$method}($record));
            $component->options(['web' => 'Same', 'mail' => 'Same', '0' => 'Zero']);
            $this->assertSame(['items' => ['Same', 'Zero', 'Same', '<unknown>']], $component->{$method}($record));
            $dto = $component instanceof BadgeListColumn ? $component->toData() : $component->toData($record);
            $this->assertSame('badge-list', $dto->type);
            $this->assertSame([], $dto->props);
            foreach ([null, []] as $value) {
                $record->choices = $value;
                $this->assertSame(['items' => []], $component->{$method}($record));
            }
            foreach (['web', [1 => 'web'], ['key' => 'web'], [0], [false], [[]]] as $value) {
                $record->choices = $value;
                try {
                    $component->{$method}($record);
                    $this->fail('Invalid list accepted');
                } catch (InvalidArgumentException $error) {
                    $this->assertStringContainsString('choices', $error->getMessage());
                }
            }
        }
    }

    public function test_overflow_is_optional_and_defers_minimum_precedence_to_astryx(): void
    {
        foreach ([BadgeListColumn::class, BadgeListEntry::class] as $class) {
            $component = $class::make('choices');
            $record = new Post;
            $dto = fn () => $component instanceof BadgeListColumn ? $component->toData() : $component->toData($record);
            $component->overflow();
            $this->assertSame(['overflow' => ['minVisibleItems' => 0, 'maxVisibleItems' => null, 'maxRows' => 1]], $dto()->props);
            $component->overflow(minVisibleItems: 3, maxVisibleItems: 1, maxRows: 2);
            $this->assertSame(['minVisibleItems' => 3, 'maxVisibleItems' => 1, 'maxRows' => 2], $dto()->props['overflow']);
            $component->overflow(false);
            $this->assertSame([], $dto()->props);
            foreach ([[-1, null, 1], [0, -1, 1], [0, null, 0]] as [$min, $max, $rows]) {
                try {
                    $component->overflow(true, $min, $max, $rows);
                    $this->fail('Invalid overflow accepted');
                } catch (InvalidArgumentException) {
                    $this->addToAssertionCount(1);
                }
            }
        }
    }
}
