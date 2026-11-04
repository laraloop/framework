<?php

namespace Laraloop\Tests\Unit;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Laraloop\Details\Entries\LinkEntry;
use Laraloop\Tables\Columns\LinkColumn;
use Laraloop\Tests\TestCase;

class LinkPresentationTest extends TestCase
{
    public function test_destinations_are_independent_of_text_and_validated_after_callbacks(): void
    {
        $record = new class extends Model {};
        foreach ([LinkColumn::class, LinkEntry::class] as $class) {
            $surface = $class::make('value');
            $content = fn () => $surface instanceof LinkColumn ? $surface->cellData($record) : $surface->content($record);
            foreach ([null, '', '/local', 'https://example.test'] as $value) {
                $record->value = $value;
                $this->assertSame(['text' => $value, 'url' => $value === '' ? null : $value], $content());
            }
            $record->value = '<b>Literal</b>';
            $surface->url(function ($value, $model) use ($record) {
                $this->assertSame('<b>Literal</b>', $value);
                $this->assertSame($record, $model);

                return '/destination';
            });
            $this->assertSame(['text' => '<b>Literal</b>', 'url' => '/destination'], $content());
            $data = $surface instanceof LinkColumn ? $surface->toData() : $surface->toData($record);
            $this->assertSame(['openInNewTab' => false], $data->props);
            $surface->openInNewTab();
            $data = $surface instanceof LinkColumn ? $surface->toData() : $surface->toData($record);
            $this->assertSame(['openInNewTab' => true], $data->props);
            $record->value = null;
            $surface->url('/fixed')->formatUsing(fn ($value, $model) => $value === null && $model === $record ? 'Fallback' : null);
            $this->assertSame(['text' => 'Fallback', 'url' => '/fixed'], $content());
            $surface->formatUsing(fn () => null);
            $this->assertNull($content()['text']);
            $surface->url(fn () => null);
            $this->assertNull($content()['url']);
            foreach ([fn () => 'javascript:alert(1)', fn () => false, fn () => []] as $callback) {
                $surface->url($callback);
                try {
                    $content();
                    $this->fail('Unsafe resolved URL accepted');
                } catch (InvalidArgumentException $error) {
                    $this->assertStringContainsString('value', $error->getMessage());
                }
            }
            $record->value = [];
            $fresh = $class::make('value')->url('/fixed');
            try {
                $fresh instanceof LinkColumn ? $fresh->cellData($record) : $fresh->content($record);
                $this->fail('Invalid text accepted');
            } catch (InvalidArgumentException $error) {
                $this->assertStringContainsString('value', $error->getMessage());
            }
        }
    }
}
