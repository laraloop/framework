<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Laraloop\Actions\Action;
use Laraloop\Actions\CreateAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Relations\BelongsToMany;
use Laraloop\Relations\HasMany;
use Laraloop\Relations\RelationQuery;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tests\Fixtures\RelatedManyTestCase;
use Laraloop\Tests\Fixtures\RelationFieldPost;
use Laraloop\Tests\Fixtures\RelationFieldResource;
use Laraloop\Tests\Fixtures\RelationFieldsProvider;
use Laraloop\Tests\Fixtures\RelationTag;
use Laraloop\Tests\Fixtures\RelationTagResource;

class RelatedBelongsToManyTest extends RelatedManyTestCase
{
    public function test_native_projection_counts_scopes_and_parent_isolation(): void
    {
        Schema::table('relation_post_tag', fn (Blueprint $t) => $t->string('name')->default('Pivot name'));
        $a = $this->tag('a');
        $this->tag('b');
        $this->tag('secret', ['tenant' => 9]);
        $post = $this->source();
        $other = $this->source(['title' => 'Other']);
        $post->tags()->attach(['a', 'secret']);
        $other->tags()->attach('b');
        RelationTag::addGlobalScope('hidden', fn ($q) => $q->whereRaw('0=1'));
        RelationFieldsProvider::$targetQuery = fn ($q) => $q->withoutGlobalScope('hidden')->with('posts')->withCount('posts');
        RelationFieldResource::$related[0]->table($this->relatedTable()->columns([TextColumn::make('name')->formatUsing(function ($value, $record) {
            $this->assertTrue($record->relationLoaded('posts'));
            $this->assertSame(1, $record->posts_count);
            $this->assertNotNull($record->pivot);

            return $value;
        })]));
        $this->page($this->url($post))->assertOk()->assertJsonPath('props.table.pagination.total', 1)->assertJsonPath('props.table.rows.0.key', 'route-a')->assertJsonPath('props.table.rows.0.cells.name.text', 'Name a')->assertJsonPath('props.table.rows.0.actions.0.behavior.kind', 'link')->assertJsonPath('props.table.rows.0.actions.0.behavior.url', '/relations/tags/route-a');
        $this->page($this->url($post).'?sort=')->assertOk()->assertJsonPath('props.table', null);
        $this->actingAs($this->user(['view_tags' => false]));
        $this->page($this->url($post))->assertForbidden();
    }

    public function test_empty_related_exposes_attach_and_blocks_inherited_crud_commands(): void
    {
        $post = $this->source();
        $this->page($this->url($post))->assertOk()->assertJsonPath('props.table.rows', [])->assertJsonPath('props.relation.actions.0.behavior.kind', 'record-picker');
        $this->tag('a');
        $post->tags()->attach('a');
        RelationFieldResource::$related[0]->table($this->relatedTable()->rowActions([ViewAction::make(), EditAction::make(), Action::make('custom')->action(fn () => null)])->rowAction('edit')->standaloneActions([CreateAction::make()]));
        $this->page($this->url($post))->assertOk()->assertJsonCount(1, 'props.table.rows.0.actions')->assertJsonPath('props.table.rowAction', null)->assertJsonPath('props.relation.actions', []);
        foreach (['/create', '/route-a', '/route-a/edit'] as $suffix) {
            $this->get($this->url($post).$suffix)->assertNotFound();
        }
        $this->post($this->url($post).'/_actions/custom', $this->invocation(['kind' => 'record', 'recordKey' => 'route-a']))->assertNotFound();
    }

    public function test_relation_configuration_checks_native_type_model_registration_and_connection(): void
    {
        $post = $this->source();
        $request = Request::create('/');
        $resolver = app(RelationQuery::class);
        $definition = RelationFieldResource::$related[0];
        $config = app(PanelRegistry::class)->resolveResource('tests:relation-fields', RelationTagResource::class, 'target');
        foreach ([HasMany::make('tags'), BelongsToMany::make('missing')] as $invalid) {
            try {
                $resolver->relationship($invalid, $post, $config);
                $this->fail('Invalid type accepted');
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
        config(['database.connections.other' => config('database.connections.testing')]);
        RelationFieldsProvider::$connection = 'other';
        $post = new class extends RelationFieldPost
        {
            public function getConnectionName(): ?string
            {
                return 'testing';
            }
        };
        $this->expectExceptionMessage('parent connection');
        $resolver->relationship($definition, $post, $config);
    }
}
