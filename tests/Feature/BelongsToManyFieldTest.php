<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Laraloop\Forms\Fields\BelongsToMany;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Relations\BelongsToManyQuery;
use Laraloop\Tests\Fixtures\RelationFieldPost;
use Laraloop\Tests\Fixtures\RelationFieldResource;
use Laraloop\Tests\Fixtures\RelationFieldsProvider;
use Laraloop\Tests\Fixtures\RelationFieldsTestCase;
use Laraloop\Tests\Fixtures\RelationTag;
use Laraloop\Tests\Fixtures\RelationTagResource;

class BelongsToManyFieldTest extends RelationFieldsTestCase
{
    public function test_common_query_preserves_scopes_eager_loading_counts_and_grouped_or(): void
    {
        $this->tag('a');
        $this->tag('b', ['tenant' => 2]);
        RelationTag::addGlobalScope('hidden', fn ($q) => $q->whereRaw('0=1'));
        RelationFieldsProvider::$targetQuery = fn ($q) => $q->withoutGlobalScope('hidden')->with('posts')->withCount('posts');
        $field = RelationFieldResource::tags()->query(fn ($q) => $q->where(fn ($nested) => $nested->where('code', 'a')->orWhere('code', 'b')));
        $query = (new BelongsToManyQuery($field, $this->context()))->query();
        $found = $query->firstOrFail();
        $this->assertSame('a', $found->code);
        $this->assertSame(0, $found->posts_count);
        $this->assertTrue($found->relationLoaded('posts'));
        $this->assertCount(1, $query->get());
    }

    public function test_mismatched_registration_type_and_connection_are_configuration_errors(): void
    {
        $cases = [
            BelongsToMany::make('author')->resource(RelationTagResource::class, 'target')->titleAttribute('name'),
            BelongsToMany::make('tags')->resource(RelationFieldResource::class)->titleAttribute('title'),
            BelongsToMany::make('tags')->resource(RelationTagResource::class)->titleAttribute('name'),
        ];
        foreach ($cases as $field) {
            try {
                $field->toData($this->context());
                $this->fail('Expected a configuration error.');
            } catch (InvalidArgumentException $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
        config(['database.connections.other' => config('database.connections.sqlite')]);
        $record = $this->source();
        RelationFieldsProvider::$targetQuery = fn ($q) => $q->setQuery(DB::connection('other')->table('relation_tags'));
        $this->expectException(InvalidArgumentException::class);
        RelationFieldResource::tags()->toData($this->context($record));
    }

    public function test_lookup_is_independent_of_pivot_and_index_query_and_uses_association_keys(): void
    {
        $this->tag('0007');
        $this->tag('0008');
        $this->tag('hidden', ['tenant' => 2]);
        $this->tag('inactive', ['active' => false]);
        $field = RelationFieldResource::tags()->minQueryLength(2)->optionsLimit(1);
        RelationFieldResource::$definition = Form::make()->schema([$field]);
        $url = '/relations/posts/_fields/tags/options?operation=create';
        $this->getJson($url.'&q=N')->assertExactJson(['items' => []]);
        $this->getJson($url.'&q=Name')->assertExactJson(['items' => [['id' => '0007', 'label' => 'Name 0007', 'auxiliaryData' => ['description' => 'Description 0007']]]]);
        $this->assertDatabaseCount('relation_post_tag', 0);
        $this->getJson($url)->assertJsonCount(1, 'items');
        $field->hasEntriesOnFocus(false);
        $this->getJson($url)->assertExactJson(['items' => []]);
        $this->actingAs($this->user(['view_tags' => false]));
        $this->getJson($url.'&q=Name')->assertForbidden();
    }

    public function test_create_edit_omission_and_clear_preserve_string_keys_and_ignore_loaded_relations(): void
    {
        $a = $this->tag('0007');
        $b = $this->tag('b');
        $this->post('/relations/posts', ['title' => 'Created', 'tags' => ['0007', 'b']])->assertRedirect();
        $post = RelationFieldPost::firstOrFail();
        $post->setRelation('tags', collect());
        $this->assertSame(['0007', 'b'], RelationFieldResource::tags()->resolve($post));
        $this->page('/relations/posts/'.$post->id.'/edit')->assertOk()->assertJsonPath('props.form.values.tags', ['0007', 'b'])->assertJsonPath('props.form.schema.1.props.selectedOptions.0.id', '0007');
        $this->patch('/relations/posts/'.$post->id, ['title' => 'Omitted'])->assertRedirect();
        $this->assertDatabaseCount('relation_post_tag', 2);
        $this->patchJson('/relations/posts/'.$post->id, ['title' => 'Clear', 'tags' => []])->assertOk()->assertJsonPath('saved', true);
        $this->assertDatabaseCount('relation_post_tag', 0);
        $this->assertDatabaseCount('relation_tags', 2);
    }

    public function test_validation_rejects_malformed_values_and_does_not_write_on_other_errors(): void
    {
        $this->tag('a');
        $post = $this->source();
        $post->tags()->attach('a');
        foreach (['a', 3, false, [''], [' '], [3], ['a', 'a'], ['key' => 'a']] as $value) {
            $this->patchJson('/relations/posts/'.$post->id, ['title' => 'Changed', 'tags' => $value])->assertUnprocessable()->assertJsonValidationErrors('tags');
        }
        $this->patchJson('/relations/posts/'.$post->id, ['title' => '', 'tags' => []])->assertUnprocessable()->assertJsonValidationErrors('title');
        $this->assertSame('Original', $post->fresh()->title);
        $this->assertDatabaseCount('relation_post_tag', 1);
        $this->patchJson('/relations/posts/'.$post->id, ['title' => 'Null', 'tags' => null])->assertOk();
        $this->assertDatabaseCount('relation_post_tag', 0);
        RelationFieldResource::$definition = Form::make()->schema([RelationFieldResource::tags()->rules(['required'])]);
        $this->patchJson('/relations/posts/'.$post->id, [])->assertUnprocessable()->assertJsonValidationErrors('tags');
        $post->tags()->attach('a');
        $this->patchJson('/relations/posts/'.$post->id, [])->assertOk();
        $this->patchJson('/relations/posts/'.$post->id, ['tags' => []])->assertUnprocessable();
    }

    public function test_http_normalization_preserves_omission_and_authorizes_all_nullable_clears(): void
    {
        $this->tag('a');
        $post = $this->source();
        $post->tags()->attach('a');
        $url = '/relations/posts/'.$post->id;
        $this->patchJson($url, ['title' => 'Omitted'])->assertOk();
        $this->assertDatabaseCount('relation_post_tag', 1);
        foreach ([[], null, '', '   '] as $value) {
            $post->tags()->sync(['a']);
            Gate::define('detachRelationTag', fn () => false);
            $this->patchJson($url, ['title' => 'Denied', 'tags' => $value])->assertUnprocessable()->assertJsonValidationErrors('tags');
            $this->assertDatabaseCount('relation_post_tag', 1);
            $this->assertNotSame('Denied', $post->fresh()->title);
            Gate::define('detachRelationTag', fn () => true);
            $this->patchJson($url, ['title' => 'Cleared', 'tags' => $value])->assertOk();
            $this->assertDatabaseCount('relation_post_tag', 0);
        }
    }

    public function test_current_titles_ignore_local_candidates_and_unavailable_ids_are_kept_private(): void
    {
        $this->tag('a', ['active' => false]);
        $this->tag('secret', ['tenant' => 2]);
        $post = $this->source();
        $post->tags()->attach(['a', 'secret']);
        $options = $this->getJson('/relations/posts/'.$post->id.'/edit')->assertOk()->json('form.schema.1.props.selectedOptions');
        $this->assertSame([['id' => 'a', 'label' => 'Name a', 'auxiliaryData' => ['description' => 'Description a']], ['id' => 'secret', 'label' => 'Record inaccessible']], $options);
        $this->patchJson('/relations/posts/'.$post->id, ['title' => 'Keep', 'tags' => ['a', 'secret']])->assertOk();
        $this->postJson('/relations/posts', ['title' => 'Forged current', 'tags' => ['a'], 'selectedOptions' => [['id' => 'a']]])->assertUnprocessable()->assertJsonValidationErrors('tags');
        $this->assertDatabaseCount('posts', 1);
    }

    public function test_nonparticipating_field_and_multipart_empty_marker(): void
    {
        $this->tag('a');
        $post = $this->source();
        $post->tags()->attach('a');
        RelationFieldResource::$definition = Form::make()->schema([RelationFieldResource::tags()->onlyOnCreate()]);
        $this->patchJson('/relations/posts/'.$post->id, ['tags' => []])->assertOk();
        $this->assertDatabaseCount('relation_post_tag', 1);
        RelationFieldResource::$definition = null;
        $this->post('/relations/posts/'.$post->id, ['_method' => 'patch', 'title' => 'Multipart', '_laraloop_empty_arrays' => ['tags']])->assertRedirect();
        $this->assertDatabaseCount('relation_post_tag', 0);
    }

    public function test_invalid_resource_context_and_model_fail_clearly(): void
    {
        $this->expectException(InvalidArgumentException::class);
        RelationFieldResource::tags()->toData(new FormContext('action'));
    }
}
