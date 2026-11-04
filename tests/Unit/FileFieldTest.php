<?php

namespace Laraloop\Tests\Unit;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Laraloop\Forms\Fields\File;
use Laraloop\Forms\Fields\Image;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Tests\Fixtures\UploadPanel;
use Laraloop\Tests\Fixtures\UploadRecord;
use Laraloop\Tests\Fixtures\UploadResource;
use Laraloop\Tests\Fixtures\UploadTestCase;
use Laraloop\Uploads\ResourceUploads;

class FileFieldTest extends UploadTestCase
{
    private function context(): FormContext
    {
        return new FormContext('create', new UploadRecord, Request::create('/'), UploadPanel::make(), UploadResource::make());
    }

    private function validate(File $field, array $draft): array
    {
        $form = Form::make()->schema([$field]);
        $context = $this->context();

        return $form->validate($context, (new ResourceUploads($form, $context))->normalize(['file' => $draft]));
    }

    public function test_limits_use_actual_bytes_mime_and_raster_dimensions(): void
    {
        $file = File::make('file')->disk('uploads')->acceptedFileTypes(['text/plain'])->maxSize(100);
        $this->assertInstanceOf(UploadedFile::class, $this->validate($file, $this->upload(str_repeat('a', 100), 'fake.pdf'))['file']);
        $image = Image::make('file')->disk('uploads')->maxSize(10000)->dimensions(minWidth: 10, maxWidth: 20, maxHeight: 20);
        $this->assertInstanceOf(UploadedFile::class, $this->validate($image, ['action' => 'replace', 'file' => UploadedFile::fake()->image('photo.png', 10, 20)])['file']);
        foreach ([[$file, $this->upload(str_repeat('a', 101))], [$file, $this->upload("%PDF-1.7\n1 0 obj\n<< /Type /Catalog >>\nendobj\n", 'spoof.txt')], [$image, $this->upload('not an image', 'photo.png')], [$image, $this->upload('<svg xmlns="http://www.w3.org/2000/svg"><rect width="10" height="10"/></svg>', 'photo.svg')], [$image, ['action' => 'replace', 'file' => UploadedFile::fake()->image('photo.png', 21, 10)]], [$image, ['action' => 'replace', 'file' => UploadedFile::fake()->image('photo.png', 9, 10)]]] as [$field,$draft]) {
            try {
                $this->validate($field, $draft);
                $this->fail('Invalid upload accepted.');
            } catch (ValidationException $error) {
                $this->assertSame(['file'], array_keys($error->errors()));
                $this->assertNotEmpty($error->errors()['file'][0]);
            }
        }
    }

    public function test_invalid_configuration_and_unsupported_contexts_fail_during_preparation(): void
    {
        foreach ([fn () => File::make('file')->disk(''), fn () => File::make('file')->directory('../files'), fn () => File::make('file')->maxSize(0), fn () => File::make('file')->acceptedFileTypes([]), fn () => File::make('file')->acceptedFileTypes(['image/*']), fn () => Image::make('file')->acceptedFileTypes(['image/svg+xml']), fn () => Image::make('file')->dimensions(minWidth: 20, maxWidth: 10), fn () => File::make('file')->storeSize('file'), fn () => File::make('file')->storeSize('size')->storeOriginalName('size'), fn () => File::make('file')->storeSize('size')->storeAsJson(), fn () => File::make('file')->storeAsJson()->storeSize('size'), fn () => File::make('file')->mode('multiple')] as $build) {
            try {
                $build();
                $this->fail('Invalid declaration accepted.');
            } catch (InvalidArgumentException $error) {
                $this->assertNotEmpty($error->getMessage());
            }
        }
        foreach ([new FormContext('action'), new FormContext('edit', new UploadRecord)] as $context) {
            try {
                Form::make()->schema([File::make('file')])->toData($context);
                $this->fail('Unsupported context accepted.');
            } catch (InvalidArgumentException $error) {
                $this->assertStringContainsString('Resource', $error->getMessage());
            }
        }
        foreach ([File::make('file'), File::make('file')->disk('missing')->acceptedFileTypes(['text/plain'])->maxSize(1)] as $field) {
            try {
                Form::make()->schema([$field])->toData($this->context());
                $this->fail('Incomplete configuration accepted.');
            } catch (InvalidArgumentException $error) {
                $this->assertNotEmpty($error->getMessage());
            }
        }
    }

    public function test_metadata_collisions_and_reserved_marker_are_configuration_errors(): void
    {
        $file = File::make('file')->disk('uploads')->acceptedFileTypes(['text/plain'])->maxSize(100)->storeSize('bytes');
        foreach ([[$file, Text::make('bytes')], [$file, File::make('other')->disk('uploads')->acceptedFileTypes(['text/plain'])->maxSize(100)->storeSize('bytes')], [Text::make('_laraloop_empty_arrays')]] as $schema) {
            try {
                new ResourceUploads(Form::make()->schema($schema), $this->context());
                $this->fail('Conflicting attributes accepted.');
            } catch (InvalidArgumentException $error) {
                $this->assertNotEmpty($error->getMessage());
            }
        }
    }
}
