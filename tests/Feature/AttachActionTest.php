<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Laraloop\Actions\AttachAction;
use Laraloop\Tables\Columns\FileColumn;
use Laraloop\Tests\Fixtures\AttachNameColumn;
use Laraloop\Tests\Fixtures\RelatedManyTestCase;
use Laraloop\Tests\Fixtures\RelationFieldResource;
use Laraloop\Tests\Fixtures\RelationFieldsProvider;
use Laraloop\Tests\Fixtures\RelationTag;

class AttachActionTest extends RelatedManyTestCase
{
    public function test_candidates_paginate_search_and_exclude_real_membership_not_related_scope(): void
    {
        $post = $this->source();
        foreach (range(1, 23) as $i) {
            $this->tag(sprintf('%02d', $i));
        }
        $this->tag('private', ['tenant' => 9]);
        $this->tag('inactive', ['active' => false]);
        $post->tags()->attach('01');
        RelationFieldResource::$related[0]->query(fn ($q) => $q->whereRaw('0=1'));
        $this->candidates($post)->assertOk()->assertJsonPath('table.pagination.total', 22)->assertJsonCount(10, 'table.rows')->assertJsonPath('table.rows.0.key', 'route-02');
        $this->candidates($post, ['page' => 2])->assertOk()->assertJsonPath('table.rows.0.key', 'route-12');
        $filter = [['field' => '__search', 'operator' => 'contains', 'value' => ['type' => 'string', 'value' => 'Name 23']]];
        $this->candidates($post, ['filters' => json_encode($filter)])->assertOk()->assertJsonPath('table.pagination.total', 1);
        $this->candidates($post, ['filters' => 'invalid'])->assertUnprocessable();
        $this->candidates($post, ['sort' => ''])->assertUnprocessable();
        $this->candidates($post, ['unknown' => 'x'])->assertUnprocessable();
        RelationFieldResource::$related[0]->table($this->relatedTable()->standaloneActions([AttachAction::make()]));
        $this->candidates($post)->assertOk()->assertJsonPath('table.rows.0.cells.__record_title.text', 'Tag: Name 02');
    }

    public function test_attach_uses_route_keys_preserves_pivot_and_ignores_already_attached_permissions(): void
    {
        $post = $this->source();
        $this->tag('a');
        $this->tag('b');
        $post->tags()->attach('a', ['note' => 'Preserved']);
        Gate::define('attachRelationTag', fn ($user, $parent, $tag) => $tag->code !== 'a');
        $this->attach($post, ['route-a', 'route-b'])->assertRedirect();
        $this->assertSame(['a', 'b'], $post->tags()->orderBy('code')->pluck('code')->all());
        $this->assertSame('Preserved', $post->tags()->where('code', 'a')->first()->pivot->note);
        $this->attach($post, ['route-a'])->assertSessionHasNoErrors();
    }

    public function test_invalid_or_denied_selections_never_partially_attach(): void
    {
        $post = $this->source();
        $this->tag('a');
        $this->tag('inactive', ['active' => false]);
        $this->tag('secret', ['tenant' => 9]);
        foreach ([[], null, 'route-a', [1], ['route-a', 'route-a'], ['route-a', 'route-inactive'], ['route-a', 'route-secret'], ['route-a', 'missing']] as $keys) {
            $this->attach($post, $keys)->assertSessionHasErrorsIn('laraloopAction');
            $this->assertSame(0, $post->tags()->count());
        }
        Gate::define('attachRelationFieldPost', fn () => false);
        $this->attach($post, ['route-a'])->assertSessionHasErrorsIn('laraloopAction', 'recordKeys');
        $this->assertSame(0, $post->tags()->count());
    }

    public function test_attach_rolls_back_actual_partial_sql_failure(): void
    {
        $post = $this->source();
        $this->tag('a');
        $this->tag('b');
        DB::statement("CREATE TRIGGER fail_attach BEFORE INSERT ON relation_post_tag WHEN NEW.tag_code = 'b' BEGIN SELECT RAISE(ABORT, 'test failure'); END");
        $this->withoutExceptionHandling();
        try {
            $this->attach($post, ['route-a', 'route-b']);
            $this->fail('Expected failure');
        } catch (QueryException) {
        }
        $this->assertSame(0, $post->tags()->count());
    }

    public function test_declared_file_column_and_extension_use_candidate_context_and_view_policy(): void
    {
        Schema::table('relation_tags', fn ($table) => $table->string('document')->nullable());
        $post = $this->source();
        $this->tag('a', ['document' => 'private/a.txt']);
        Storage::disk('uploads')->put('private/a.txt', 'Private candidate');
        $table = $this->picker()->columns([
            FileColumn::make('document')->disk('uploads'),
            AttachNameColumn::make('name'),
        ]);
        RelationFieldResource::$related[0]->table($this->relatedTable()->standaloneActions([AttachAction::make()->table($table)]));
        $data = $this->candidates($post)->assertOk();
        $url = $data->json('table.rows.0.cells.document.downloadUrl');
        $this->assertStringContainsString('/_actions/attach/_files/route-a/document/download', $url);
        $data->assertJsonPath('table.columns.1.type', 'test:attach-name');
        RelationFieldResource::$related[0]->query(fn () => throw new \LogicException('Attach files must not use the Related query'));
        $this->get($url)->assertOk()->assertDownload('a.txt');
        $post->tags()->attach('a');
        $this->get($url)->assertOk();
        $this->get(str_replace('/document/', '/undeclared/', $url))->assertNotFound();
        $this->actingAs($this->user(['read_tags' => false]));
        $this->get($url)->assertForbidden();
    }

    public function test_attach_preserves_eloquent_configuration_and_never_calls_save_hooks(): void
    {
        $post = $this->source();
        $this->tag('a');
        RelationTag::addGlobalScope('hidden', fn ($q) => $q->whereRaw('0=1'));
        RelationFieldsProvider::$targetQuery = fn ($q) => $q->withoutGlobalScope('hidden')->with('posts')->withCount('posts');
        $check = function ($user, $parent, $tag) {
            $this->assertTrue($tag->relationLoaded('posts'));
            $this->assertSame(0, $tag->posts_count);

            return true;
        };
        Gate::define('attachRelationTag', $check);
        RelationFieldResource::$before = RelationFieldResource::$after = fn () => throw new \LogicException('Unexpected save hook');
        $this->attach($post, ['route-a'])->assertSessionHasNoErrors();
        $this->assertSame(1, DB::table('relation_post_tag')->count());
    }
}
