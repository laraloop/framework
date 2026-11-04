<?php

namespace Laraloop\Tests\Unit;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Laraloop\Details\Entries\ImageEntry;
use Laraloop\Tables\Columns\ImageColumn;
use Laraloop\Tests\TestCase;

class ImagePresentationTest extends TestCase
{
    public function test_defaults_callbacks_and_independent_dimensions(): void
    {
        $record = new class extends Model {};
        foreach ([ImageColumn::class, ImageEntry::class] as $class) {
            $surface = $class::make('value');
            $content = fn () => $surface instanceof ImageColumn ? $surface->cellData($record) : $surface->content($record);
            $this->assertSame(['src' => null, 'alt' => ''], $content());
            $record->value = '/image.svg';
            $this->assertSame(['src' => '/image.svg', 'alt' => ''], $content());
            $surface->src(function ($value, $model) use ($record) {
                $this->assertSame('/image.svg', $value);
                $this->assertSame($record, $model);

                return '/other.svg';
            })->alt(fn ($value, $model) => $value.' '.$model->getKey());
            $this->assertSame(['src' => '/other.svg', 'alt' => '/image.svg '], $content());
            $data = $surface instanceof ImageColumn ? $surface->toData() : $surface->toData($record);
            $this->assertSame(['imageWidth' => 96, 'ratio' => 1, 'fit' => 'cover'], $data->props);
            $surface->imageWidth(80)->ratio(1.5)->fit('contain')->alt('Example')->src('/fixed.svg');
            if ($surface instanceof ImageColumn) {
                $data = $surface->width(240)->minWidth(120)->toData();
                $this->assertSame(240, $data->width);
                $this->assertSame(120, $data->minWidth);
            } else {
                $data = $surface->toData($record);
            }
            $this->assertSame(['imageWidth' => 80, 'ratio' => 1.5, 'fit' => 'contain'], $data->props);
            $surface->fit('center')->src(fn () => null);
            $this->assertSame(['src' => null, 'alt' => 'Example'], $content());
            foreach ([fn () => '//host/img', fn () => 1] as $callback) {
                $surface->src($callback);
                try {
                    $content();
                    $this->fail('Unsafe source accepted');
                } catch (InvalidArgumentException $error) {
                    $this->assertStringContainsString('value', $error->getMessage());
                }
            }
            $record->value = null;
        }
    }

    public function test_invalid_size_and_ratio_are_not_silently_corrected(): void
    {
        foreach (['imageWidth' => [0, -1], 'ratio' => [0, -1, INF, NAN], 'fit' => ['stretch', '']] as $method => $values) {
            foreach ($values as $value) {
                try {
                    ImageColumn::make('value')->{$method}($value);
                    $this->fail('Invalid setting accepted');
                } catch (InvalidArgumentException $error) {
                    $this->assertStringContainsString('value', $error->getMessage());
                }
            }
        }
        $record = new class extends Model {};
        $this->expectException(InvalidArgumentException::class);
        ImageEntry::make('value')->alt(fn () => false)->content($record);
    }
}
