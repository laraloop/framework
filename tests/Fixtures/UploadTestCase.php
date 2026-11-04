<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Laraloop\Tests\TestCase;

abstract class UploadTestCase extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), UploadProvider::class];
    }

    protected function setUp(): void
    {
        parent::setUp();
        Schema::table('posts', function (Blueprint $table): void {
            $table->string('attachment')->nullable();
            $table->string('attachment_name')->nullable();
            $table->integer('attachment_size')->nullable();
            $table->string('attachment_extension')->nullable();
            $table->json('cover')->nullable();
            $table->json('tags')->nullable();
            $table->integer('post_id')->nullable();
            $table->integer('quantity')->nullable();
            $table->softDeletes();
        });
        config(['filesystems.disks.uploads' => ['driver' => 'local', 'root' => storage_path('framework/testing/uploads')]]);
        Storage::fake('uploads');
        $this->actingAs($this->user());
    }

    /** @var list<resource> */
    private array $uploadStreams = [];

    protected function upload(string $content = 'document', string $name = 'notes.txt'): array
    {
        $stream = tmpfile();
        fwrite($stream, $content);
        $this->uploadStreams[] = $stream;

        // A real UploadedFile inspects bytes; Laravel's testing File reports MIME from its name.
        return ['action' => 'replace', 'file' => new UploadedFile(stream_get_meta_data($stream)['uri'], $name, 'application/octet-stream', null, true)];
    }

    protected function tearDown(): void
    {
        foreach ($this->uploadStreams as $stream) {
            fclose($stream);
        }
        parent::tearDown();
    }

    protected function existing(): UploadRecord
    {
        Storage::disk('uploads')->put('old/document.txt', 'old contents');

        return UploadRecord::create(['title' => 'Existing', 'user_id' => 1, 'status' => 'published', 'attachment' => 'old/document.txt', 'attachment_name' => 'Existing.txt', 'attachment_size' => 12, 'attachment_extension' => 'txt', 'tags' => ['old']]);
    }
}
