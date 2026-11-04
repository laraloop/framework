<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Laraloop\Forms\Fields\File;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Tests\Fixtures\UploadPanel;
use Laraloop\Tests\Fixtures\UploadRecord;
use Laraloop\Tests\Fixtures\UploadResource;
use Laraloop\Tests\Fixtures\UploadTestCase;
use Laraloop\Uploads\ResourceUploads;
use RuntimeException;

class ResourceUploadLifecycleTest extends UploadTestCase
{
    private function field(): File
    {
        return File::make('attachment')->disk('uploads')->acceptedFileTypes(['text/plain'])->maxSize(100)->storeOriginalName('attachment_name')->storeSize('attachment_size')->rules(['nullable']);
    }

    private function failsSave(string $url, array $input, string $message): void
    {
        $this->withoutExceptionHandling();
        try {
            $this->patch($url, $input);
            $this->fail('Expected save failure.');
        } catch (RuntimeException $error) {
            $this->assertSame($message, $error->getMessage());
        }
    }

    public function test_before_save_failure_cleans_new_file_but_keeps_old(): void
    {
        $record = $this->existing();
        UploadResource::$before = fn () => throw new RuntimeException('Before failed');
        $this->failsSave('/uploads/files/'.$record->id, ['title' => 'Rejected', 'attachment' => $this->upload()], 'Before failed');
        $this->assertSame('old/document.txt', $record->fresh()->attachment);
        $this->assertSame(['old/document.txt'], Storage::disk('uploads')->allFiles());
    }

    public function test_fill_failure_and_cancelled_save_clean_only_new_files(): void
    {
        $record = $this->existing();
        $field = new class('attachment') extends File
        {
            public function fill(Model $record, mixed $value): void
            {
                throw new RuntimeException('Fill failed');
            }
        };
        UploadResource::$definition = Form::make()->schema([$field->disk('uploads')->acceptedFileTypes(['text/plain'])->maxSize(100)]);
        $this->failsSave('/uploads/files/'.$record->id, ['attachment' => $this->upload()], 'Fill failed');
        $this->assertSame(['old/document.txt'], Storage::disk('uploads')->allFiles());
        UploadResource::$definition = Form::make()->schema([$this->field()]);
        UploadRecord::saving(fn () => false);
        $this->failsSave('/uploads/files/'.$record->id, ['attachment' => $this->upload()], 'Resource persistence was cancelled.');
        $this->assertSame(['old/document.txt'], Storage::disk('uploads')->allFiles());
        $this->assertSame('old/document.txt', $record->fresh()->attachment);
    }

    public function test_post_sql_and_after_save_errors_keep_new_referenced_file_and_old_file(): void
    {
        $record = $this->existing();
        UploadResource::$definition = Form::make()->schema([$this->field()->pruneAtReplace()]);
        UploadResource::$after = fn () => throw new RuntimeException('After failed');
        $this->failsSave('/uploads/files/'.$record->id, ['attachment' => $this->upload()], 'After failed');
        $first = $record->fresh()->attachment;
        $this->assertNotSame('old/document.txt', $first);
        Storage::disk('uploads')->assertExists(['old/document.txt', $first]);
        UploadResource::$after = null;
        UploadRecord::saved(fn () => throw new RuntimeException('Saved event failed'));
        $this->failsSave('/uploads/files/'.$record->id, ['attachment' => $this->upload('second')], 'Saved event failed');
        $second = $record->fresh()->attachment;
        $this->assertNotSame($first, $second);
        Storage::disk('uploads')->assertExists(['old/document.txt', $first, $second]);
    }

    public function test_pruning_options_are_independent_and_follow_confirmed_reference(): void
    {
        $record = $this->existing();
        UploadResource::$definition = Form::make()->schema([$this->field()->pruneAtRemove()]);
        $this->patchJson('/uploads/files/'.$record->id, ['attachment' => $this->upload()])->assertOk();
        Storage::disk('uploads')->assertExists('old/document.txt');
        $first = $record->fresh()->attachment;
        $this->patchJson('/uploads/files/'.$record->id, ['attachment' => ['action' => 'remove']])->assertOk();
        Storage::disk('uploads')->assertMissing($first);
        $record->refresh()->update(['attachment' => 'old/document.txt']);
        UploadResource::$definition = Form::make()->schema([$this->field()->pruneAtReplace()]);
        $this->patchJson('/uploads/files/'.$record->id, ['attachment' => ['action' => 'remove']])->assertOk();
        Storage::disk('uploads')->assertExists('old/document.txt');
        $record->refresh()->update(['attachment' => 'old/document.txt']);
        $this->patchJson('/uploads/files/'.$record->id, ['attachment' => $this->upload()])->assertOk();
        Storage::disk('uploads')->assertMissing('old/document.txt');
        Storage::disk('uploads')->assertExists($record->fresh()->attachment);
    }

    public function test_hook_changing_expected_reference_prevents_pruning(): void
    {
        $record = $this->existing();
        UploadResource::$definition = Form::make()->schema([$this->field()->pruneAtReplace()]);
        UploadResource::$before = function ($context): void {
            $context->record->attachment = 'old/document.txt';
        };
        $this->patchJson('/uploads/files/'.$record->id, ['attachment' => $this->upload()])->assertOk();
        $this->assertSame('old/document.txt', $record->fresh()->attachment);
        $this->assertCount(2, Storage::disk('uploads')->allFiles());
    }

    public function test_external_commit_and_rollback_control_pruning(): void
    {
        $record = $this->existing();
        UploadResource::$definition = Form::make()->schema([$this->field()->pruneAtReplace()]);
        DB::beginTransaction();
        $this->patchJson('/uploads/files/'.$record->id, ['attachment' => $this->upload()])->assertOk();
        $rolledBack = $record->fresh()->attachment;
        Storage::disk('uploads')->assertExists('old/document.txt');
        DB::rollBack();
        $this->assertSame('old/document.txt', $record->fresh()->attachment);
        Storage::disk('uploads')->assertExists(['old/document.txt', $rolledBack]);
        DB::beginTransaction();
        $this->patchJson('/uploads/files/'.$record->id, ['attachment' => $this->upload()])->assertOk();
        Storage::disk('uploads')->assertExists('old/document.txt');
        DB::commit();
        Storage::disk('uploads')->assertMissing('old/document.txt');
    }

    public function test_deletion_and_force_deletion_do_not_prune(): void
    {
        $record = $this->existing();
        UploadResource::$definition = Form::make()->schema([$this->field()->pruneAtRemove()->pruneAtReplace()]);
        $record->delete();
        Storage::disk('uploads')->assertExists('old/document.txt');
        $record->restore();
        Storage::disk('uploads')->assertExists('old/document.txt');
        $record->forceDelete();
        Storage::disk('uploads')->assertExists('old/document.txt');
    }

    public function test_storage_failure_cleans_generated_paths_and_cleanup_failure_is_reported_without_failing_save(): void
    {
        $record = $this->existing();
        $disk = Storage::disk('uploads');
        $failing = \Mockery::mock($disk)->makePartial();
        $failing->shouldReceive('putFileAs')->once()->andReturn(false);
        Storage::set('uploads', $failing);
        $this->failsSave('/uploads/files/'.$record->id, ['title' => 'Test', 'attachment' => $this->upload()], 'The file could not be stored.');
        $this->assertSame('old/document.txt', $record->fresh()->attachment);
        $this->assertSame(['old/document.txt'], $disk->allFiles());
        Storage::set('uploads', $disk);
        $reporter = \Mockery::mock(ExceptionHandler::class);
        $reporter->shouldReceive('report')->once()->with(\Mockery::on(fn ($error) => $error->getMessage() === 'Cleanup failed'));
        $this->app->instance(ExceptionHandler::class, $reporter);
        $failing = \Mockery::mock($disk)->makePartial();
        $failing->shouldReceive('delete')->once()->with('old/document.txt')->andThrow(new RuntimeException('Cleanup failed'));
        Storage::set('uploads', $failing);
        UploadResource::$definition = Form::make()->schema([$this->field()->pruneAtReplace()]);
        $this->patchJson('/uploads/files/'.$record->id, ['attachment' => $this->upload()])->assertOk();
        $this->assertNotSame('old/document.txt', $record->fresh()->attachment);
        $disk->assertExists(['old/document.txt', $record->fresh()->attachment]);
    }

    public function test_pruning_uses_the_model_connection_commit_not_the_default_connection(): void
    {
        config(['database.connections.upload_other' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        Schema::connection('upload_other')->create('posts', function (Blueprint $table): void {
            $table->id();
            $table->string('attachment')->nullable();
            $table->string('attachment_name')->nullable();
            $table->integer('attachment_size')->nullable();
            $table->string('status')->default('draft');
            $table->boolean('is_featured')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
        Storage::disk('uploads')->put('other.txt', 'old');
        $record = UploadRecord::on('upload_other')->create(['attachment' => 'other.txt']);
        $context = new FormContext('edit', $record, null, UploadPanel::make(), UploadResource::make());
        $form = Form::make()->schema([$this->field()->pruneAtRemove()]);
        $other = DB::connection('upload_other');
        foreach ([false, true] as $commit) {
            $record->refresh();
            $other->beginTransaction();
            $attempt = new ResourceUploads($form, $context);
            $values = $form->validate($context, $attempt->normalize(['attachment' => ['action' => 'remove']]));
            $form->fill($context, $attempt->store($values));
            $record->save();
            $attempt->prune();
            Storage::disk('uploads')->assertExists('other.txt');
            if ($commit) {
                $other->commit();
                Storage::disk('uploads')->assertMissing('other.txt');
            } else {
                $other->rollBack();
                Storage::disk('uploads')->assertExists('other.txt');
            }
        }
    }
}
