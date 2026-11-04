<?php

namespace Laraloop\Tests\Unit;

use InvalidArgumentException;
use Laraloop\Uploads\FileReference;
use PHPUnit\Framework\TestCase;

class FileReferenceTest extends TestCase
{
    public function test_explicit_formats_and_safe_metadata(): void
    {
        $this->assertNull(FileReference::read('private', null));
        $file = FileReference::read('private', 'files/test.txt');
        $this->assertSame('test.txt', $file->originalName);
        $this->assertNull($file->size);
        $json = ['path' => 'files/abc.png', 'originalName' => 'café.png', 'size' => 123, 'mimeType' => 'image/png', 'extension' => 'png'];
        $this->assertSame($json, FileReference::read('private', $json, true)->toJson());
        $this->assertSame('café.png', FileReference::safeName("C:\\fakepath\\café.png\r\n"));
        $this->assertSame(0, FileReference::read('private', 'files/empty.txt', size: 0)->size);
        foreach ([['files/test.txt', true], [$json, false], [['path' => 'x'], true], [false, false], ['', false], ['../x', false], ['/x', false], ['x/../y', false], ['https://host/file', false], ['x\\y', false], ["x\0y", false], ['a//b', false]] as [$value, $format]) {
            try {
                FileReference::read('private', $value, $format);
                $this->fail('Invalid file reference accepted.');
            } catch (InvalidArgumentException $exception) {
                $this->assertNotEmpty($exception->getMessage());
            }
        }
    }
}
