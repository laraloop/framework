<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laraloop\Forms\Fields\File;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Tests\Fixtures\UploadParent;
use Laraloop\Tests\Fixtures\UploadRecord;
use Laraloop\Tests\Fixtures\UploadResource;
use Laraloop\Tests\Fixtures\UploadTestCase;

class ResourceUploadTest extends UploadTestCase
{
    public function test_create_keep_replace_and_remove_use_both_formats_and_server_metadata(): void
    {
        $this->post('/uploads/files', ['title' => 'New', 'attachment' => $this->upload(), 'cover' => ['action' => 'replace', 'file' => UploadedFile::fake()->image('cover.png', 20, 10)], 'attachment_size' => 999, 'attachment_name' => 'forged'])
            ->assertRedirect();
        $record = UploadRecord::firstOrFail();
        $this->assertSame('notes.txt', $record->attachment_name);
        $this->assertSame(8, $record->attachment_size);
        $this->assertSame('txt', $record->attachment_extension);
        $this->assertSame('image/png', $record->cover['mimeType']);
        Storage::disk('uploads')->assertExists([$record->attachment, $record->cover['path']]);
        $original = $record->getAttributes();
        $this->patch('/uploads/files/'.$record->id, ['title' => 'Keep', 'attachment' => ['action' => 'keep'], 'cover' => ['action' => 'keep']])->assertRedirect();
        $record->refresh();
        foreach (['attachment', 'attachment_name', 'attachment_size', 'attachment_extension', 'cover'] as $key) {
            $this->assertSame($original[$key], $record->getAttributes()[$key]);
        }
        $old = $record->attachment;
        $this->patchJson('/uploads/files/'.$record->id, ['title' => 'Remove', 'attachment' => ['action' => 'remove'], 'cover' => ['action' => 'remove']])->assertExactJson(['saved' => true]);
        $record->refresh();
        foreach (['attachment', 'attachment_name', 'attachment_size', 'attachment_extension', 'cover'] as $key) {
            $this->assertNull($record->getAttribute($key));
        }
        Storage::disk('uploads')->assertExists($old);
        $this->patch('/uploads/files/'.$record->id, ['title' => 'Replace', 'attachment' => $this->upload('updated')])->assertRedirect();
        $this->assertNotSame($old, $record->fresh()->attachment);
    }

    public function test_invalid_form_or_file_never_writes_either_upload(): void
    {
        foreach ([['title' => ''], ['attachment' => $this->upload(str_repeat('x', 101))], ['cover' => ['action' => 'replace', 'file' => UploadedFile::fake()->createWithContent('cover.png', 'not an image')]]] as $invalid) {
            $this->postJson('/uploads/files', array_replace(['title' => 'New', 'attachment' => $this->upload(), 'cover' => ['action' => 'replace', 'file' => UploadedFile::fake()->image('cover.png', 20, 10)]], $invalid))->assertUnprocessable();
            $this->assertSame([], Storage::disk('uploads')->allFiles());
            $this->assertSame(0, UploadRecord::count());
        }
        $this->actingAs($this->user(['manage_posts' => false]));
        $this->post('/uploads/files', ['title' => 'Denied', 'attachment' => $this->upload()])->assertForbidden();
        $this->assertSame([], Storage::disk('uploads')->allFiles());
    }

    public function test_required_kept_file_is_not_revalidated_under_new_upload_limits(): void
    {
        $record = $this->existing();
        UploadResource::$definition = Form::make()->schema([File::make('attachment')->disk('uploads')->acceptedFileTypes(['application/pdf'])->maxSize(1)->rules(['required'])]);
        $this->patchJson('/uploads/files/'.$record->id, ['attachment' => ['action' => 'keep']])->assertOk();
        $this->patchJson('/uploads/files/'.$record->id, ['attachment' => ['action' => 'remove']])->assertUnprocessable()->assertJsonValidationErrors('attachment');
        $this->assertSame('old/document.txt', $record->fresh()->attachment);
    }

    public function test_omitted_required_file_validates_the_preserved_value_without_mutating_input_or_metadata(): void
    {
        $record = $this->existing();
        $original = $record->only(['attachment', 'attachment_name', 'attachment_size', 'attachment_extension']);
        UploadResource::$definition = Form::make()->schema([
            Text::make('title')->rules(['required']),
            File::make('attachment')->disk('uploads')->maxSize(1)->acceptedFileTypes(['application/pdf'])
                ->storeOriginalName('attachment_name')->storeSize('attachment_size')->storeExtension('attachment_extension')
                ->rules(['required'])->pruneAtReplace()->pruneAtRemove(),
        ]);
        foreach ([[], ['attachment' => ['action' => 'keep']]] as $input) {
            UploadResource::$before = function ($context) use ($input): void {
                $this->assertSame(array_key_exists('attachment', $input), $context->request->exists('attachment'));
                $this->assertSame($input['attachment'] ?? null, $context->request->input('attachment'));
            };
            $this->patchJson('/uploads/files/'.$record->id, ['title' => 'Preserved', ...$input])->assertOk();
            $this->assertSame($original, $record->fresh()->only(array_keys($original)));
            $this->assertSame(['old/document.txt'], Storage::disk('uploads')->allFiles());
            $this->assertSame('old contents', Storage::disk('uploads')->get('old/document.txt'));
        }
        UploadResource::$before = null;
        $this->patchJson('/uploads/files/'.$record->id, ['title' => 'Remove', 'attachment' => ['action' => 'remove']])
            ->assertUnprocessable()->assertJsonValidationErrors('attachment');
        $this->postJson('/uploads/files', ['title' => 'Missing'])->assertUnprocessable()->assertJsonValidationErrors('attachment');
        $empty = UploadRecord::create(['title' => 'Empty', 'user_id' => 1, 'status' => 'draft']);
        $this->patchJson('/uploads/files/'.$empty->id, ['title' => 'Missing'])->assertUnprocessable()->assertJsonValidationErrors('attachment');
        $this->assertSame($original, $record->fresh()->only(array_keys($original)));
        $this->assertSame('Empty', $empty->fresh()->title);
        $this->assertSame(['old/document.txt'], Storage::disk('uploads')->allFiles());
    }

    public function test_malformed_drafts_cannot_assign_or_delete_existing_paths(): void
    {
        $record = $this->existing();
        foreach (['old/document.txt', null, ['action' => 'keep', 'path' => 'other.txt'], ['action' => 'remove', 'file' => UploadedFile::fake()->createWithContent('x.txt', 'x')], ['action' => 'replace'], ['action' => 'unknown']] as $draft) {
            $this->patchJson('/uploads/files/'.$record->id, ['title' => 'Invalid', 'attachment' => $draft])->assertUnprocessable()->assertJsonValidationErrors('attachment');
            $this->assertSame('old/document.txt', $record->fresh()->attachment);
        }
        Storage::disk('uploads')->assertExists('old/document.txt');
    }

    public function test_absent_and_nonparticipating_fields_preserve_the_old_reference(): void
    {
        $record = $this->existing();
        $this->patchJson('/uploads/files/'.$record->id, ['title' => 'No file'])->assertOk();
        UploadResource::$definition = Form::make()->schema([File::make('attachment')->rules(['required'])->onlyOnCreate()]);
        $this->patchJson('/uploads/files/'.$record->id, ['attachment' => $this->upload()])->assertOk();
        $this->assertSame('old/document.txt', $record->fresh()->attachment);
        $this->assertSame(['old/document.txt'], Storage::disk('uploads')->allFiles());
    }

    public function test_multipart_spoof_and_empty_arrays_keep_false_and_zero(): void
    {
        $record = $this->existing();
        $this->post('/uploads/files/'.$record->id, ['_method' => 'patch', 'title' => 'Multipart', 'attachment' => $this->upload(), '_laraloop_empty_arrays' => ['tags'], 'is_featured' => '0', 'quantity' => '0'])->assertRedirect();
        $record->refresh();
        $this->assertSame([], $record->tags);
        $this->assertFalse($record->is_featured);
        $this->assertSame(0, $record->quantity);
        foreach (['tags', ['unknown'], ['tags', 'tags'], ['tags[x]'], [['tags']]] as $marker) {
            $this->patchJson('/uploads/files/'.$record->id, ['title' => 'Invalid', '_laraloop_empty_arrays' => $marker])->assertUnprocessable();
        }
        $this->patchJson('/uploads/files/'.$record->id, ['title' => 'Invalid', 'tags' => ['kept'], '_laraloop_empty_arrays' => ['tags']])->assertUnprocessable();
        $this->assertSame('Multipart', $record->fresh()->title);
    }

    public function test_related_save_keeps_parent_and_hook_order(): void
    {
        $parent = UploadParent::create(['title' => 'Parent', 'user_id' => 1]);
        $seen = [];
        UploadResource::$before = function ($context) use (&$seen): void {
            $seen[] = 'before';
            Storage::disk('uploads')->assertExists($context->record->attachment);
            $context->record->post_id = 999;
        };
        UploadResource::$after = function ($context) use (&$seen): void {
            $seen[] = 'after';
            $this->assertTrue($context->record->exists);
        };
        $this->post('/uploads/parents/'.$parent->id.'/uploads', ['title' => 'Related', 'attachment' => $this->upload()])->assertRedirect('/uploads/parents/'.$parent->id.'/uploads');
        $child = UploadRecord::where('title', 'Related')->firstOrFail();
        $this->assertSame($parent->id, $child->post_id);
        $this->assertSame(['before', 'after'], $seen);
    }

    public function test_excessive_request_body_is_rejected_by_laravel_before_storage(): void
    {
        $this->call('POST', '/uploads/files', [], [], [], ['CONTENT_LENGTH' => PHP_INT_MAX, 'HTTP_ACCEPT' => 'application/json'])->assertStatus(413);
        $this->assertSame(0, UploadRecord::count());
        $this->assertSame([], Storage::disk('uploads')->allFiles());
    }
}
