<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Laraloop\Forms\Fields\BelongsTo;
use Laraloop\Forms\Fields\File;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Tests\Fixtures\RelationFieldPost;
use Laraloop\Tests\Fixtures\RelationFieldResource;
use Laraloop\Tests\Fixtures\RelationFieldsProvider;
use Laraloop\Tests\Fixtures\RelationFieldsTestCase;
use Laraloop\Tests\Fixtures\RelationTagResource;
use RuntimeException;

class ResourceRelationshipPersistenceTest extends RelationFieldsTestCase
{
    public function test_transaction_depends_on_declared_relationships_even_when_the_value_is_omitted(): void
    {
        $post = $this->source();
        $tag = $this->tag('kept');
        $post->tags()->attach($tag);
        foreach ([true, false] as $withRelationship) {
            RelationFieldResource::$definition = Form::make()->schema([
                Text::make('title'), ...($withRelationship ? [RelationFieldResource::tags()] : []),
            ]);
            $levels = [];
            RelationFieldResource::$before = function ($context) use (&$levels) {
                $levels[] = $context->record->getConnection()->transactionLevel();
            };
            RelationFieldResource::$after = function ($context) use (&$levels) {
                $levels[] = $context->record->getConnection()->transactionLevel();
            };
            $this->patchJson('/relations/posts/'.$post->id, ['title' => 'Changed'])->assertOk();
            $this->assertSame([$withRelationship ? 1 : 0, 0], $levels);
            $this->assertSame(['kept'], $post->fresh()->tags->pluck('code')->all());
        }
    }

    public function test_after_save_validation_error_keeps_its_default_bag_and_committed_data(): void
    {
        $post = $this->source();
        RelationFieldResource::$after = fn () => throw ValidationException::withMessages(['followup' => 'After save failed']);
        $this->patch('/relations/posts/'.$post->id, ['title' => 'Committed', 'tags' => []])
            ->assertSessionHasErrors('followup', errorBag: 'default')
            ->assertSessionDoesntHaveErrors('followup', errorBag: 'laraloopResource');
        $this->assertSame('Committed', $post->fresh()->title);
    }

    public function test_related_create_preserves_parent_and_uses_the_same_json_and_inertia_path(): void
    {
        $parent = $this->tag('parent');
        $this->tag('chosen');
        RelationFieldResource::$definition = Form::make()->schema([
            Text::make('title')->rules(['required']),
            BelongsTo::make('author')->resource(RelationTagResource::class, 'target')->titleAttribute('name')->rules(['required']),
            RelationFieldResource::tags(),
        ]);
        $url = '/relations/tags/'.$parent->slug.'/authoredPosts';
        $this->getJson($url.'/create')->assertOk()->assertJsonPath('form.values.author', 'parent');
        $this->post($url, ['title' => 'Related', 'author' => 'forged', 'tags' => ['chosen']])->assertRedirect($url);
        $post = RelationFieldPost::firstOrFail();
        $this->assertSame('parent', $post->author_code);
        $this->assertDatabaseHas('relation_post_tag', ['post_id' => $post->id, 'tag_code' => 'chosen']);
    }

    public function test_transaction_uses_the_source_connection_even_when_it_is_not_default(): void
    {
        config(['database.connections.relation_source' => config('database.connections.sqlite')]);
        $schema = Schema::connection('relation_source');
        $schema->create('posts', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->integer('user_id');
            $t->string('status');
            $t->boolean('is_featured');
            $t->timestamps();
        });
        $schema->create('relation_tags', function (Blueprint $t) {
            $t->id();
            $t->string('code');
            $t->string('slug');
            $t->string('name');
            $t->string('description');
            $t->integer('tenant')->default(1);
            $t->boolean('active')->default(true);
        });
        $schema->create('relation_post_tag', function (Blueprint $t) {
            $t->integer('post_id');
            $t->string('tag_code');
            $t->string('note')->nullable();
            $t->timestamps();
        });
        RelationFieldsProvider::$connection = 'relation_source';
        $this->tag('a');
        Gate::define('attachRelationTag', fn ($u, $post, $tag) => $post->getConnection()->transactionLevel() === 1 && DB::connection('sqlite')->transactionLevel() === 0);
        $this->postJson('/relations/posts', ['title' => 'Secondary', 'tags' => ['a']])->assertOk();
        $this->assertSame(1, DB::connection('relation_source')->table('posts')->count());
        $this->assertDatabaseCount('posts', 0);
        Gate::define('attachRelationTag', fn () => false);
        $this->postJson('/relations/posts', ['title' => 'Rollback', 'tags' => ['a']])->assertUnprocessable();
        $this->assertSame(1, DB::connection('relation_source')->table('posts')->count());
    }

    public function test_partial_storage_failure_discards_new_files_before_model_save(): void
    {
        RelationFieldResource::$definition = Form::make()->schema([
            Text::make('title'),
            File::make('attachment')->disk('uploads')->directory('new')->acceptedFileTypes(['text/plain'])->maxSize(1024),
            File::make('creation_note')->disk('uploads')->directory('second')->acceptedFileTypes(['text/plain'])->maxSize(1024),
            RelationFieldResource::tags(),
        ]);
        $disk = Storage::disk('uploads');
        $calls = 0;
        Storage::shouldReceive('disk')->with('uploads')->andReturnUsing(function () use ($disk, &$calls) {
            if (++$calls === 2) {
                throw new RuntimeException('Second file failed');
            }

            return $disk;
        });
        $this->postJson('/relations/posts', ['title' => 'Failed', 'tags' => [], 'attachment' => $this->upload(), 'creation_note' => $this->upload()])->assertServerError();
        $this->assertSame([], $disk->allFiles());
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_second_field_denial_rolls_back_source_and_first_pivot_and_after_save_never_runs(): void
    {
        $this->tag('a');
        $post = $this->source();
        $calls = 0;
        RelationFieldResource::$definition = Form::make()->schema([Text::make('title'), RelationFieldResource::tags(), RelationFieldResource::tags('otherTags')]);
        RelationFieldResource::$after = function () use (&$calls) {
            $calls++;
        };
        $this->patchJson('/relations/posts/'.$post->id, ['title' => 'Changed', 'tags' => ['a'], 'otherTags' => ['missing']])->assertUnprocessable()->assertJsonValidationErrors('otherTags');
        $this->assertSame('Original', $post->fresh()->title);
        $this->assertDatabaseCount('relation_post_tag', 0);
        $this->assertDatabaseCount('relation_post_other_tag', 0);
        $this->assertSame(0, $calls);
    }

    public function test_policy_sees_saved_key_and_before_save_values_after_save_sees_fresh_pivot(): void
    {
        $this->tag('a');
        $observed = [];
        RelationFieldResource::$before = fn ($c) => $c->record->title = 'Prepared';
        Gate::define('attachRelationTag', function ($user, $post, $tag) {
            return $post->exists && $post->title === 'Prepared' && $post->getConnection()->transactionLevel() > 0;
        });
        RelationFieldResource::$after = function ($c) use (&$observed) {
            $observed = [$c->record->tags->pluck('code')->all(), $c->record->getConnection()->transactionLevel()];
        };
        $this->postJson('/relations/posts', ['title' => 'Submitted', 'tags' => ['a']])->assertOk();
        $this->assertSame([['a'], 0], $observed);
        $post = RelationFieldPost::firstOrFail();
        $post->tags()->updateExistingPivot('a', ['note' => 'Keep']);
        $before = DB::table('relation_post_tag')->first();
        $this->patchJson('/relations/posts/'.$post->id, ['title' => 'Again', 'tags' => ['a']])->assertOk();
        $this->assertEquals($before, DB::table('relation_post_tag')->first());
    }

    public function test_after_save_failure_keeps_committed_data_and_outer_transaction_retains_its_semantics(): void
    {
        $this->tag('a');
        $post = $this->source();
        RelationFieldResource::$after = fn () => throw new RuntimeException('after failure');
        $this->patchJson('/relations/posts/'.$post->id, ['title' => 'Committed', 'tags' => ['a']])->assertServerError();
        $this->assertSame('Committed', $post->fresh()->title);
        $this->assertDatabaseCount('relation_post_tag', 1);
        $level = null;
        RelationFieldResource::$after = function ($c) use (&$level) {
            $level = $c->record->getConnection()->transactionLevel();
        };
        DB::beginTransaction();
        try {
            $this->patchJson('/relations/posts/'.$post->id, ['title' => 'Outer', 'tags' => []])->assertOk();
            $this->assertSame(1, $level);
        } finally {
            DB::rollBack();
        }
        $this->assertSame('Committed', $post->fresh()->title);
        $this->assertDatabaseCount('relation_post_tag', 1);
    }

    public function test_real_pivot_failure_and_cancelled_model_save_roll_back_without_after_save(): void
    {
        $this->tag('a');
        $post = $this->source();
        $calls = 0;
        RelationFieldResource::$after = function () use (&$calls) {
            $calls++;
        };
        DB::statement("CREATE TRIGGER reject_relation_insert BEFORE INSERT ON relation_post_tag BEGIN SELECT RAISE(ABORT, 'pivot rejected'); END");
        $this->patchJson('/relations/posts/'.$post->id, ['title' => 'Changed', 'tags' => ['a']])->assertServerError();
        $this->assertSame('Original', $post->fresh()->title);
        $this->assertDatabaseCount('relation_post_tag', 0);
        DB::statement('DROP TRIGGER reject_relation_insert');
        RelationFieldPost::saving(fn () => false);
        $this->patchJson('/relations/posts/'.$post->id, ['title' => 'Cancelled', 'tags' => ['a']])->assertServerError();
        $this->assertSame('Original', $post->fresh()->title);
        $this->assertSame(0, $calls);
    }

    public function test_upload_is_retained_on_pivot_rollback_and_old_file_is_not_pruned(): void
    {
        Storage::disk('uploads')->put('old.txt', 'old');
        $post = $this->source(['attachment' => 'old.txt']);
        RelationFieldResource::$definition = Form::make()->schema([Text::make('title'), File::make('attachment')->disk('uploads')->directory('new')->acceptedFileTypes(['text/plain'])->maxSize(1024)->pruneAtReplace(), RelationFieldResource::tags()]);
        $this->patch('/relations/posts/'.$post->id, ['title' => 'Changed', 'attachment' => $this->upload(), 'tags' => ['missing']])->assertSessionHasErrors('tags', errorBag: 'laraloopResource');
        $this->assertSame('old.txt', $post->fresh()->attachment);
        Storage::disk('uploads')->assertExists('old.txt');
        $this->assertCount(1, Storage::disk('uploads')->files('new'));
        $this->assertSame('Original', $post->fresh()->title);
    }
}
