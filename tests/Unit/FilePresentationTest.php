<?php

namespace Laraloop\Tests\Unit;

use InvalidArgumentException;
use Laraloop\Details\Entries\FileEntry;
use Laraloop\Tables\Columns\FileColumn;
use Laraloop\Tables\Columns\ImageColumn;
use Laraloop\Tables\TableCells;
use Laraloop\Tests\Fixtures\UploadTestCase;

class FilePresentationTest extends UploadTestCase
{
    public function test_storage_configuration_is_explicit_and_widgets_cannot_prepare_it_even_when_empty(): void
    {
        foreach ([
            fn () => FileColumn::make('file')->toData(),
            fn () => FileColumn::make('file')->disk('missing')->toData(),
            fn () => ImageColumn::make('file')->fromJson()->toData(),
            fn () => ImageColumn::make('file')->src('/image.png')->disk('uploads'),
            fn () => ImageColumn::make('file')->disk('uploads')->src('/image.png'),
            fn () => FileEntry::make('file')->fromJson()->sizeAttribute('bytes'),
            fn () => FileColumn::make('file')->sizeAttribute('bytes')->fromJson(),
            fn () => TableCells::columns([FileColumn::make('file')->disk('uploads')]),
            fn () => TableCells::columns([ImageColumn::make('file')->disk('uploads')]),
        ] as $prepare) {
            try {
                $prepare();
                $this->fail('Invalid file declaration accepted.');
            } catch (InvalidArgumentException $error) {
                $this->assertNotEmpty($error->getMessage());
            }
        }
    }
}
