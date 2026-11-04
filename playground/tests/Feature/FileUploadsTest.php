<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FileUploadsTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_crud_and_related_use_private_storage_and_existing_resource_paths(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $this->actingAs($user);
        Storage::fake('post_media');
        $parent = Post::factory()->create(['user_id' => $user->id]);
        $data = ['name' => 'File demo', 'post' => (string) $parent->id, 'tags' => ['review'],
            'document' => ['action' => 'replace', 'file' => UploadedFile::fake()->createWithContent('notes.txt', 'Private document')],
            'cover' => ['action' => 'replace', 'file' => UploadedFile::fake()->image('cover.png', 80, 60)]];
        $this->post('/admin/file-attachments', $data)->assertSessionHasNoErrors()->assertRedirect();
        $record = Attachment::sole();
        $this->assertSame($parent->id, $record->post_id);
        $this->assertSame('upload-demo', $record->media_type);
        Storage::disk('post_media')->assertExists([$record->document, $record->cover['path']]);
        $url = '/admin/file-attachments/'.$record->id;
        $page = $this->getJson($url)->assertOk();
        $this->get($page->json('detail.schema.1.content.downloadUrl'))->assertOk()->assertDownload('notes.txt');
        $this->get($page->json('detail.schema.2.content.src'))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->getJson($url.'/edit')->assertOk()->assertJsonPath('form.values.document.action', 'keep');
        $data['name'] = 'Related file';
        $this->post('/admin/file-posts/'.$parent->id.'/attachments', $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(2, $parent->attachments()->where('media_type', 'upload-demo')->count());
        $this->get('/admin/file-posts/'.$parent->id)->assertOk();
        $this->get('/admin/file-attachments')->assertOk();
        $this->patchJson($url, ['name' => 'Kept', 'post' => (string) $parent->id, 'document' => ['action' => 'keep']])->assertOk();
        $this->assertSame($record->document, $record->fresh()->document);
    }
}
