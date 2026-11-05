<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Laraloop\Actions\Action;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Details\Entries\FileEntry;
use Laraloop\Details\Entries\TextEntry;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Relations\HasOne;
use Laraloop\Tests\Fixtures\CommentResource;
use Laraloop\Tests\Fixtures\HasOnePanel;
use Laraloop\Tests\Fixtures\HasOneParentResource;
use Laraloop\Tests\Fixtures\HasOneTestCase;
use Laraloop\Tests\Fixtures\LookupComment;
use Laraloop\Tests\Fixtures\RelatedResource;
use Laraloop\Tests\Fixtures\SoftRelatedResource;

class HasOneRelationsTest extends HasOneTestCase
{
    public function test_reads_single_detail_with_native_keys_and_preserves_query_configuration(): void
    {
        $record = $this->child();
        LookupComment::addGlobalScope('hidden', fn ($q) => $q->where('approved', false));
        app(PanelRegistry::class)->resource('tests:has-one', 'tests:lookup:default')->query(fn ($q) => $q->where('tenant', 1)->withoutGlobalScope('hidden'));
        Gate::before(function ($user, $ability, $arguments) {
            if ($ability === 'view' && $arguments[0] instanceof LookupComment && request()->route('relation') === 'profile') {
                $this->assertTrue($arguments[0]->relationLoaded('post'));
                $this->assertSame(1, $arguments[0]->post_count);
            }
        });
        HasOneParentResource::$definitions = [$this->definition()->detail(fn ($d) => $d->schema([TextEntry::make('body')->label('Local biography')])->actions([EditAction::make('change')->primary()])),
            HasOne::make('unused')->resource(RelatedResource::class)->query(fn () => throw new \LogicException('Inactive relation queried'))];
        $page = $this->page($this->url().'?sort=invalid&filters=invalid')->assertOk()->assertJsonPath('component', 'ResourceHasOne');
        $page->assertJsonPath('props.recordKey', '0007')->assertJsonPath('props.recordNavigation.activeKey', 'relation:profile')
            ->assertJsonPath('props.relation.record.key', $record->slug)->assertJsonPath('props.relation.detail.schema.0.label', 'Local biography')
            ->assertJsonPath('props.relation.actions.0.behavior.url', $this->url('/'.$record->slug.'/edit'))->assertJsonMissingPath('props.table');
        $this->page('/has-one/comments/'.$record->slug)->assertOk()->assertJsonPath('props.detail.schema.0.label', 'body');
        $this->assertSame(0, CommentResource::$tableCalls);
    }

    public function test_default_is_empty_but_filtered_or_denied_record_is_not(): void
    {
        $this->page($this->url())->assertOk()->assertJsonPath('props.relation.record', null)
            ->assertJsonPath('props.relation.detail', null)->assertJsonPath('props.relation.actions.0.behavior.url', $this->url('/create'));
        $record = $this->child(['body' => 'filtered']);
        $this->page($this->url())->assertNotFound();
        $record->update(['body' => 'Private']);
        Gate::before(fn ($user, $ability, $args) => $ability === 'view' && $args[0] instanceof LookupComment ? false : null);
        $this->page($this->url())->assertForbidden()->assertDontSee('Private');
    }

    public function test_parent_and_target_access_and_registration_remain_required(): void
    {
        $this->child();
        $this->actingAs($this->user(['read_posts' => false]));
        $this->page($this->url())->assertForbidden();
        $this->actingAs($this->user(['id' => 2]));
        $this->page($this->url())->assertNotFound();
        $this->actingAs($this->user());
        Gate::before(fn ($u, $a, $args) => $a === 'viewAny' && $args[0] === LookupComment::class ? false : null);
        $this->page($this->url())->assertForbidden();
    }

    public function test_ambiguous_target_registration_is_not_chosen_implicitly(): void
    {
        $registry = new PanelRegistry;
        $registry->register(new class extends HasOnePanel
        {
            public function resources(): array
            {
                return [...parent::resources(), RelatedResource::make('other')->routeSlug('other-profiles')];
            }
        });
        app()->instance(PanelRegistry::class, $registry);
        $this->withoutExceptionHandling();
        $this->expectExceptionMessage('Missing or ambiguous Resource registration:');
        $this->page($this->url());
    }

    public function test_no_commands_alternate_show_table_or_picker_files_are_available(): void
    {
        $record = $this->child();
        $this->get($this->url('/'.$record->slug))->assertNotFound();
        foreach (['index', 'detail', 'edit'] as $page) {
            $this->post($this->url('/_actions/edit'), ['origin' => ['page' => $page]])->assertNotFound();
            $this->getJson($this->url('/_actions/edit/form').'?'.http_build_query(['origin' => ['page' => $page]]))->assertNotFound();
        }
        $this->getJson($this->url('/_actions/attach/candidates'))->assertNotFound();
        $this->get($this->url('/_files/'.$record->slug.'/table/document/download'))->assertNotFound();
        $this->get($this->url('/_actions/attach/_files/'.$record->slug.'/document/download'))->assertNotFound();
        $this->getJson($this->url('/'.$record->slug.'/edit'))->assertNotFound();
    }

    public function test_local_file_definition_is_used_only_after_context_and_view_checks(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('private/profile.txt', 'Profile file');
        $record = $this->child(['document' => 'private/profile.txt']);
        HasOneParentResource::$definitions = [$this->definition()->detail(fn ($d) => $d->schema([FileEntry::make('document')->disk('local')]))];
        $this->page($this->url())->assertOk();
        $url = $this->url('/_files/'.$record->slug.'/detail/document/download');
        $this->get($url)->assertOk()->assertDownload();
        $this->get('/has-one/comments/_files/'.$record->slug.'/detail/document/download')->assertNotFound();
        $foreign = $this->child(['slug' => 'foreign', 'parent_title' => 'other']);
        $this->get($this->url('/_files/'.$foreign->slug.'/detail/document/download'))->assertNotFound();
        Gate::before(fn ($u, $a, $args) => $a === 'view' && $args[0] instanceof LookupComment ? false : null);
        $this->get($url)->assertForbidden();
    }

    public function test_incompatible_native_relations_are_configuration_errors(): void
    {
        $this->withoutExceptionHandling();
        foreach ([['comments', RelatedResource::class], ['latestProfile', RelatedResource::class], ['softProfile', SoftRelatedResource::class], ['profile', SoftRelatedResource::class]] as [$name, $resource]) {
            HasOneParentResource::$definitions = [HasOne::make($name)->resource($resource)];
            try {
                $this->get('/has-one/parents/0007/'.$name);
                $this->fail('Expected invalid relation');
            } catch (InvalidArgumentException $e) {
                $this->assertStringContainsString('Relation '.$name, $e->getMessage());
            }
        }
    }

    public function test_unsupported_detail_and_edit_actions_fail_instead_of_being_filtered(): void
    {
        $this->child();
        $this->withoutExceptionHandling();
        foreach ([ViewAction::make(), Action::make('edit')->action(fn () => null), EditAction::make()->dialog()] as $action) {
            RelatedResource::$detail = [$action];
            try {
                $this->page($this->url());
                $this->fail('Expected invalid Action');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
        RelatedResource::$detail = [];
        RelatedResource::$edit = [ViewAction::make()];
        $this->expectException(InvalidArgumentException::class);
        $this->page($this->url('/profile-route/edit'));
    }
}
