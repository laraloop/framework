<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Laraloop\Actions\CreateAction;
use Laraloop\Forms\Fields\BelongsTo;
use Laraloop\Forms\Fields\File;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Relations\HasOne;
use Laraloop\Tests\Fixtures\HasOneParent;
use Laraloop\Tests\Fixtures\HasOneParentResource;
use Laraloop\Tests\Fixtures\HasOneTestCase;
use Laraloop\Tests\Fixtures\LookupComment;
use Laraloop\Tests\Fixtures\LookupResource;
use Laraloop\Tests\Fixtures\RelatedResource;
use Laraloop\Tests\Fixtures\RelationResource;

class HasOneCrudTest extends HasOneTestCase
{
    public function test_create_fixes_parent_and_reuses_validation_hooks_and_model_events(): void
    {
        $this->page($this->url('/create'))->assertOk()
            ->assertJsonPath('props.form.values.post', '0007')->assertJsonPath('props.links.back.url', $this->url());
        $this->from($this->url('/create'))->post($this->url(), ['body' => '  ', 'post' => 'other'])
            ->assertSessionHasErrors(['body'], errorBag: 'laraloopResource');
        $this->assertSame(0, LookupComment::count());
        $events = [];
        RelatedResource::$beforeSaving = function ($context) use (&$events) {
            $events[] = 'before:'.$context->operation;
            $this->assertSame('0007', $context->record->parent_title);
            $context->record->body .= ' hook';
        };
        LookupComment::saved(function ($record) use (&$events) {
            $events[] = 'saved';
        });
        RelatedResource::$afterSaving = function ($context) use (&$events) {
            $events[] = 'after:'.$context->operation;
            $this->assertTrue($context->record->exists);
        };
        $this->post($this->url(), ['body' => '  Biography  ', 'post' => 'other', 'parent_title' => 'other'])->assertRedirect($this->url());
        $record = LookupComment::firstOrFail();
        $this->assertSame('0007', $record->parent_title);
        $this->assertSame('Biography hook', $record->body);
        $this->assertSame(['before:create', 'saved', 'after:create'], $events);
        $this->assertSame(1, LookupComment::count());
    }

    public function test_create_requires_empty_native_and_configured_datasets_again_at_post(): void
    {
        $this->page($this->url('/create'))->assertOk();
        $record = $this->child(['body' => 'filtered']);
        $this->page($this->url('/create'))->assertForbidden();
        $this->post($this->url(), ['body' => 'Replacement'])->assertForbidden();
        $this->assertSame('filtered', $record->fresh()->body);
        LookupComment::addGlobalScope('hidden', fn ($q) => $q->where('approved', false));
        app(PanelRegistry::class)->resource('tests:has-one', 'tests:lookup:default')->query(fn ($q) => $q->withoutGlobalScope('hidden'));
        $record->update(['body' => 'Visible through configured query']);
        $this->page($this->url())->assertOk()->assertJsonPath('props.relation.record.key', $record->slug);
        $this->page($this->url('/create'))->assertForbidden();
        $this->post($this->url(), ['body' => 'Replacement'])->assertForbidden();
        $this->assertSame(1, LookupComment::withoutGlobalScopes()->count());
    }

    public function test_ui_declarations_do_not_authorize_direct_create_and_edit(): void
    {
        HasOneParentResource::$definitions = [HasOne::make('profile')->resource(RelatedResource::class)->detail(fn ($d) => $d->actions([]))];
        $this->page($this->url())->assertOk()->assertJsonPath('props.relation.actions', []);
        $this->post($this->url(), ['body' => 'Allowed'])->assertRedirect($this->url());
        $record = LookupComment::firstOrFail();
        $this->page($this->url())->assertOk()->assertJsonPath('props.relation.actions', []);
        $this->page($this->url('/'.$record->slug.'/edit'))->assertOk();
        $this->patch($this->url('/'.$record->slug), ['body' => 'Updated'])->assertRedirect($this->url());
        $this->assertSame('Updated', $record->fresh()->body);
    }

    public function test_create_denials_and_fixed_parent_constraints_are_enforced_on_get_and_post(): void
    {
        $this->actingAs($this->user(['manage_comments' => false]));
        HasOneParentResource::$definitions = [$this->definition()->createAction(CreateAction::make()->disabledWhenUnauthorized())];
        $this->page($this->url())->assertOk()->assertJsonPath('props.relation.actions.0.disabled', true);
        $this->page($this->url('/create'))->assertForbidden();
        $this->post($this->url(), ['body' => 'Denied'])->assertForbidden();
        $this->actingAs($this->user());
        $allow = false;
        Gate::before(function ($u, $ability, $args) use (&$allow) {
            if ($ability === 'addLookupComment') {
                $this->assertInstanceOf(HasOneParent::class, $args[0]);

                return $allow;
            }
        });
        $this->page($this->url('/create'))->assertForbidden();
        $this->post($this->url(), ['body' => 'Denied'])->assertForbidden();
        $allow = true;
        HasOneParent::where('title', '0007')->update(['status' => 'draft']);
        $this->page($this->url('/create'))->assertForbidden();
        $this->post($this->url(), ['body' => 'Denied'])->assertForbidden();
        $this->assertSame(0, LookupComment::count());
    }

    public function test_edit_update_is_separate_from_child_view_and_parent_update_and_keeps_inverse(): void
    {
        $record = $this->child();
        $this->actingAs($this->user(['manage_posts' => false]));
        Gate::before(fn ($u, $ability, $args) => $ability === 'view' && $args[0] instanceof LookupComment ? false : null);
        $this->page($this->url())->assertForbidden();
        $this->page($this->url('/'.$record->slug.'/edit'))->assertOk()->assertJsonPath('props.links.back.url', $this->url());
        $events = [];
        RelatedResource::$beforeSaving = function ($c) use (&$events) {
            $events[] = $c->operation;
        };
        RelatedResource::$afterSaving = function ($c) use (&$events) {
            $events[] = $c->record->body;
        };
        $this->from($this->url('/'.$record->slug.'/edit'))->patch($this->url('/'.$record->slug), ['body' => ' '])->assertSessionHasErrors(['body'], errorBag: 'laraloopResource');
        $this->assertSame([], $events);
        $this->patch($this->url('/'.$record->slug), ['body' => 'Changed', 'post' => 'other'])->assertRedirect($this->url());
        $this->assertSame(['edit', 'Changed'], $events);
        $this->assertSame('0007', $record->fresh()->parent_title);
    }

    public function test_foreign_changed_or_denied_record_cannot_be_edited(): void
    {
        $record = $this->child(['parent_title' => 'other']);
        $this->page($this->url('/'.$record->slug.'/edit'))->assertNotFound();
        $this->patch($this->url('/'.$record->slug), ['body' => 'Wrong'])->assertNotFound();
        $record->update(['parent_title' => '0007']);
        $this->page($this->url('/'.$record->slug.'/edit'))->assertOk();
        $record->update(['parent_title' => 'other']);
        $this->patch($this->url('/'.$record->slug), ['body' => 'Wrong'])->assertNotFound();
        $record->update(['parent_title' => '0007']);
        $this->actingAs($this->user(['manage_comments' => false]));
        $this->page($this->url('/'.$record->slug.'/edit'))->assertForbidden();
        $this->patch($this->url('/'.$record->slug), ['body' => 'Wrong'])->assertForbidden();
        $this->assertSame('Biography', $record->fresh()->body);
    }

    public function test_native_unique_constraint_and_cancelled_save_do_not_replace_existing_record(): void
    {
        LookupComment::saving(fn () => false);
        $this->post($this->url(), ['body' => 'Cancelled'])->assertStatus(500);
        $this->assertSame(0, LookupComment::count());
        LookupComment::flushEventListeners();
        $record = $this->child(['tenant' => 1]);
        $this->expectException(QueryException::class);
        $this->child(['slug' => 'duplicate', 'tenant' => 1]);
    }

    public function test_remote_options_and_form_file_keep_related_access(): void
    {
        $this->getJson($this->url('/_fields/post/options').'?operation=create&q=0007')->assertOk();
        LookupResource::$definition = Form::make()->schema([
            Text::make('body')->rules(['required']),
            BelongsTo::make('numbered')->resource(RelationResource::class, 'target')->titleAttribute('title')->hasEntriesOnFocus(),
        ]);
        $this->getJson($this->url('/_fields/numbered/options').'?operation=create&q=0007')
            ->assertOk()->assertJsonCount(1, 'items')->assertJsonPath('items.0.label', '0007');
        $record = $this->child();
        $options = $this->url('/_fields/numbered/options').'?operation=edit&related_record='.$record->slug.'&q=0007';
        $this->getJson($options)->assertOk();
        Storage::fake('local');
        Storage::disk('local')->put('profile.txt', 'A profile');
        $record->update(['document' => 'profile.txt']);
        LookupResource::$definition = Form::make()->schema([Text::make('body')->rules(['required']), File::make('document')->disk('local')->directory('profiles')->acceptedFileTypes(['text/plain'])->maxSize(1024)]);
        $url = $this->url('/_files/'.$record->slug.'/form/document/download');
        $this->get($url)->assertOk()->assertDownload();
        $this->actingAs($this->user(['manage_comments' => false]));
        $this->get($url)->assertForbidden();
        $this->getJson($options)->assertForbidden();
    }
}
