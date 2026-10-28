<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Auth\Access\Response;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Laraloop\Actions\Action;
use Laraloop\Actions\DeleteAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ForceDeleteAction;
use Laraloop\Actions\RestoreAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Relations\HasMany;
use Laraloop\Tables\Filters\TrashedFilter;
use Laraloop\Tests\Fixtures\LookupComment;
use Laraloop\Tests\Fixtures\RelatedParentResource;
use Laraloop\Tests\Fixtures\RelatedProvider;
use Laraloop\Tests\Fixtures\RelatedResource;
use Laraloop\Tests\Fixtures\SoftRelatedComment;
use Laraloop\Tests\Fixtures\SoftRelatedResource;
use Laraloop\Tests\TestCase;

class ResourceRelationRecordActionsTest extends TestCase
{
    private array $calls = [];

    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), RelatedProvider::class];
    }

    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('lookup_comments', function (Blueprint $table) {
            $table->id();
            $table->string('slug');
            $table->integer('tenant');
            $table->string('parent_title');
            $table->string('body');
            $table->boolean('approved')->default(true);
            $table->softDeletes();
        });
        $this->actingAs($this->user());
        $this->record(['title' => '0007', 'status' => 'published']);
        $this->record(['title' => '0008', 'status' => 'published']);
        RelatedResource::$rows = [$this->command('row')];
        RelatedResource::$detail = [$this->command('detail')];
        RelatedResource::$edit = [$this->command('edit')];
    }

    private function command(string $group): Action
    {
        return Action::make('prefix')->authorize('update')
            ->form(Form::make()->schema([Text::make('prefix')->rules(['required', 'max:30'])]))
            ->fillForm(fn (LookupComment $record) => ['prefix' => $group.' '.$record->slug])
            ->action(function (LookupComment $record, array $data) use ($group): void {
                $this->assertTrue($record->relationLoaded('post'));
                $this->assertSame(1, $record->post_count);
                $this->calls[] = [$group, $record->slug, $data];
                $record->update(['body' => $data['prefix'].' '.$record->body]);
            });
    }

    private function child(string $slug = '00001', array $attributes = []): LookupComment
    {
        return LookupComment::create(['slug' => $slug, 'parent_title' => '0007', 'body' => 'Existing', 'tenant' => 1, ...$attributes]);
    }

    private function url(string $suffix = '', string $relation = 'comments'): string
    {
        return '/related/parents/0007/'.$relation.$suffix;
    }

    private function invocation(string $page = 'index', string $key = '00001', array $query = []): array
    {
        return ['target' => ['kind' => 'record', 'recordKey' => $key],
            'origin' => ['page' => $page, ...($page === 'index' ? ['query' => ['filters' => '[]', 'page' => 2, 'sort' => '-body', 'per_page' => 10, ...$query]] : [])],
            'data' => ['prefix' => 'Reviewed', 'body' => 'Unsaved CRUD input']];
    }

    private function prepare(array $input, string $action = 'prefix', string $relation = 'comments')
    {
        return $this->getJson($this->url('/_actions/'.$action.'/form', $relation).'?'.http_build_query($input));
    }

    public function test_dynamic_related_command_rechecks_state_and_never_accepts_another_parent(): void
    {
        $child = $this->child();
        Gate::define('approve', fn () => true);
        Gate::define('unapprove', fn () => true);
        $action = Action::make('toggle')->label(fn ($record) => $record->approved ? 'Unapprove' : 'Approve')
            ->authorize(fn ($record) => $record->approved ? 'unapprove' : 'approve')
            ->form(fn ($record) => $record->approved ? Form::make()->schema([Text::make('reason')->rules(['required'])]) : null)
            ->requiresConfirmation()->action(function ($record, $data): void {
                $this->calls[] = $data;
                $record->update(['approved' => ! $record->approved]);
            });
        RelatedResource::$rows = RelatedResource::$detail = RelatedResource::$edit = [$action];
        $this->page($this->url())->assertJsonPath('props.table.rows.0.actions.0.label', 'Unapprove');
        $child->update(['approved' => false]);
        $this->prepare($this->invocation(), 'toggle')->assertOk()->assertJsonPath('form', null)->assertJsonPath('dialog.title', 'Approve');
        $this->post($this->url('/_actions/toggle'), $this->invocation('detail'))->assertRedirect($this->url('/00001'));
        $this->assertTrue((bool) $child->fresh()->approved);
        $this->assertSame([[]], $this->calls);
        Gate::define('unapprove', fn () => false);
        $this->prepare($this->invocation('edit'), 'toggle')->assertForbidden();
        $this->post($this->url('/_actions/toggle'), $this->invocation('edit'))->assertSessionHasErrors('_action', errorBag: 'laraloopAction');
        $child->update(['parent_title' => '0008']);
        $this->prepare($this->invocation(), 'toggle')->assertNotFound();
        $this->post($this->url('/_actions/toggle'), $this->invocation())->assertNotFound();
    }

    public function test_each_group_uses_the_persisted_related_record_and_keeps_native_query_configuration(): void
    {
        $child = $this->child();
        LookupComment::addGlobalScope('hidden', fn ($q) => $q->whereRaw('0 = 1'));
        $filters = json_encode([['field' => '__search', 'operator' => 'contains', 'value' => ['type' => 'string', 'value' => 'Not in this list']]]);
        foreach (['index' => 'row', 'detail' => 'detail', 'edit' => 'edit'] as $page => $group) {
            $input = $this->invocation($page, query: ['filters' => $filters]);
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->prepare($input)->assertOk()->assertJsonPath('form.values.prefix', $group.' 00001')->assertJsonPath('excludedCount', 0);
            $this->assertCount(1, array_filter(DB::getQueryLog(), fn ($q) => str_contains($q['query'], 'from "lookup_comments"')));
            DB::disableQueryLog();
            $origin = $page === 'index' ? $this->url().'?'.http_build_query(['filters' => $filters, 'page' => 2, 'sort' => '-body', 'per_page' => 10]) : $this->url('/00001'.($page === 'edit' ? '/edit' : ''));
            $this->post($this->url('/_actions/prefix'), $input)->assertRedirect($origin);
            $this->assertSame([$group, '00001', ['prefix' => 'Reviewed']], end($this->calls));
        }
        $this->assertSame('Reviewed Reviewed Reviewed Existing', $child->fresh()->body);
        $this->page('/related/comments')->assertJsonPath('props.table.pagination.total', 0);
        $this->page($this->url().'?'.http_build_query(['filters' => $filters]))->assertJsonPath('props.table.pagination.total', 0);
        $props = $this->page($this->url('/00001'))->assertOk()->json('props');
        $this->assertSame($this->url('/_actions/prefix'), $props['actions']['header'][0]['behavior']['submitUrl']);
        $this->assertSame('00001', $props['actions']['header'][0]['recordKey']);
    }

    public function test_local_overrides_empty_groups_and_excluded_capabilities_have_no_fallback(): void
    {
        $this->child();
        RelatedParentResource::$definitions = [HasMany::make('comments')->resource(RelatedResource::class)->table(fn ($table) => $table->rowActions([$this->command('local')])), HasMany::make('otherComments')->resource(RelatedResource::class)->table(fn ($table) => $table->rowActions([]))];
        $this->prepare($this->invocation())->assertJsonPath('form.values.prefix', 'local 00001');
        $this->prepare($this->invocation('detail'))->assertJsonPath('form.values.prefix', 'detail 00001');
        $this->prepare($this->invocation(), relation: 'otherComments')->assertNotFound();
        $this->post($this->url('/_actions/prefix', 'otherComments'), $this->invocation())->assertNotFound();
        $this->prepare($this->invocation('edit'), relation: 'otherComments')->assertOk();
        foreach (['detail', 'edit'] as $page) {
            RelatedResource::${$page} = [];
            $this->prepare($this->invocation($page))->assertNotFound();
            $this->post($this->url('/_actions/prefix'), $this->invocation($page))->assertNotFound();
        }
        RelatedParentResource::$definitions = null;
        $this->prepare($this->invocation())->assertJsonPath('form.values.prefix', 'row 00001');
        RelatedResource::$rows = [ViewAction::make(), Action::make('generic')->url('/outside')];
        $this->page($this->url())->assertJsonPath('props.table.rows.0.actions.0.key', 'view')->assertJsonCount(1, 'props.table.rows.0.actions');
        foreach (['view', 'generic'] as $action) {
            $this->prepare($this->invocation(), $action)->assertNotFound();
            $this->post($this->url('/_actions/'.$action), $this->invocation())->assertNotFound();
        }
        RelatedResource::$standalone = [Action::make('import')->authorize('create')->action(fn () => $this->fail('Standalone executed'))];
        $input = [...$this->invocation(), 'target' => ['kind' => 'standalone']];
        $this->prepare($input, 'import')->assertNotFound();
        $this->post($this->url('/_actions/import'), $input)->assertNotFound();
    }

    public function test_edit_context_matches_rendering_and_is_built_only_after_record_authorization(): void
    {
        $child = $this->child();
        $builds = 0;
        RelatedResource::$editFactory = function (FormContext $context) use (&$builds, $child): Form {
            $builds++;
            $this->assertSame('edit', $context->operation);
            $this->assertTrue($context->record->is($child));
            $this->assertSame('Existing', $context->record->body);
            $this->assertSame('0007', $context->relation->parent->getRouteKey());
            $this->assertSame('comments', $context->relation->definition->name);
            $this->assertSame($context->resource, $context->relation->resource);
            $this->assertSame($context->panel, $context->relation->panel);
            $this->assertSame($context->request, $context->relation->request);

            return Form::make()->schema([Text::make('body')])->actions([$this->command('edit')]);
        };
        $this->page($this->url('/00001/edit'))->assertOk();
        $this->prepare($this->invocation('edit'))->assertOk();
        $this->assertSame(2, $builds);
        $this->actingAs($this->user(['manage_comments' => false]));
        $this->prepare($this->invocation('edit'))->assertForbidden();
        $this->post($this->url('/_actions/prefix'), $this->invocation('edit'))->assertForbidden();
        $this->assertSame(2, $builds);
        $this->actingAs($this->user(['manage_posts' => false]));
        Gate::define('addLookupComment', fn () => false);
        $this->post($this->url('/_actions/prefix'), $this->invocation('edit'))->assertRedirect($this->url('/00001/edit'));
        $this->assertSame(3, $builds);
        $this->assertSame('Reviewed Existing', $child->fresh()->body);
        RelatedResource::$editFactory = fn (FormContext $context) => Form::make()->actions($context->record->body === 'Existing' ? [$this->command('edit')] : []);
        $this->prepare($this->invocation('edit'))->assertNotFound();
        $this->post($this->url('/_actions/prefix'), $this->invocation('edit'))->assertNotFound();
    }

    public function test_context_queries_and_policies_are_rechecked_for_preparation_and_execution(): void
    {
        $child = $this->child();
        foreach (['other' => ['parent_title' => '0008'], 'tenant' => ['tenant' => 9], 'local' => ['body' => 'filtered']] as $slug => $attributes) {
            $this->child($slug, $attributes);
            foreach (['index', 'detail', 'edit'] as $page) {
                $input = $this->invocation($page, $slug);
                $this->prepare($input)->assertNotFound();
                $this->post($this->url('/_actions/prefix'), $input)->assertNotFound();
            }
        }
        $otherParent = str_replace('/0007/', '/0008/', $this->url('/_actions/prefix'));
        $this->getJson($otherParent.'/form?'.http_build_query($this->invocation()))->assertNotFound();
        $this->post($otherParent, $this->invocation())->assertNotFound();
        foreach (['panel', 'view_posts', 'read_posts', 'view_comments'] as $permission) {
            $this->actingAs($this->user([$permission => false]));
            $this->prepare($this->invocation())->assertForbidden();
            $this->post($this->url('/_actions/prefix'), $this->invocation())->assertForbidden();
        }
        $this->actingAs($this->user());
        $child->update(['body' => 'hidden-link']);
        $this->prepare($this->invocation('detail'))->assertForbidden();
        $this->post($this->url('/_actions/prefix'), $this->invocation('detail'))->assertForbidden();
        $this->prepare($this->invocation('index'))->assertOk();
        $this->prepare($this->invocation('edit'))->assertOk();
        $this->assertSame([], $this->calls);
        $child->update(['body' => 'Existing']);
        $this->prepare($this->invocation())->assertOk();
        $child->update(['parent_title' => '0008']);
        $this->post($this->url('/_actions/prefix'), $this->invocation())->assertNotFound();
        $this->assertSame('Existing', $child->fresh()->body);
    }

    public function test_denial_and_validation_return_to_origin_without_success_or_implicit_crud_save(): void
    {
        $child = $this->child();
        Gate::define('prefixAllowed', fn ($user, $record) => $record->body === 'Denied' ? Response::deny('Prefix is locked') : true);
        RelatedResource::$rows = RelatedResource::$detail = [$this->command('row')->authorize('prefixAllowed')->disabledWhenUnauthorized()];
        $this->prepare($this->invocation())->assertOk();
        $child->update(['body' => 'Denied']);
        $this->page($this->url())->assertJsonPath('props.table.rows.0.actions.0.disabled', true)->assertJsonPath('props.table.rows.0.actions.0.denial', 'Prefix is locked');
        foreach (['index', 'detail'] as $page) {
            $input = $this->invocation($page);
            $origin = $page === 'index' ? $this->url().'?filters=%5B%5D&page=2&sort=-body&per_page=10' : $this->url('/00001');
            $this->prepare($input)->assertForbidden()->assertJsonPath('message', 'Prefix is locked');
            $this->post($this->url('/_actions/prefix'), $input)->assertRedirect($origin)->assertSessionHasErrors(['_action' => 'Prefix is locked'], errorBag: 'laraloopAction');
        }
        RelatedResource::$rows = [$this->command('row')->authorize('prefixAllowed')];
        $this->page($this->url())->assertJsonPath('props.table.rows.0.actions', []);
        $child->update(['body' => 'Existing']);
        $input = [...$this->invocation('edit'), 'data' => ['body' => 'Unsaved']];
        $this->post($this->url('/_actions/prefix'), $input)->assertRedirect($this->url('/00001/edit'))->assertSessionHasErrors('prefix', errorBag: 'laraloopAction');
        $this->assertSame('Existing', $child->fresh()->body);
        $this->assertSame([], $this->calls);
        $this->assertEmpty(Inertia::getFlashed());
        foreach (['sort' => 'unknown', 'filters' => '{', 'page' => 0] as $key => $value) {
            $input = $this->invocation(query: [$key => $value]);
            $this->prepare($input)->assertUnprocessable();
            $this->post($this->url('/_actions/prefix'), $input)->assertBadRequest();
        }
        RelatedResource::$rows = [Action::make('redirect')->authorize('update')->action(fn ($record, $data) => redirect('/host-choice'))];
        $this->post($this->url('/_actions/redirect'), [...$this->invocation(), 'returnUrl' => '/forged'])->assertRedirect('/host-choice');
    }

    public function test_delete_without_soft_deletes_uses_native_events_and_distinguishes_error_and_success_origins(): void
    {
        RelatedResource::$rows = RelatedResource::$detail = RelatedResource::$edit = [DeleteAction::make()];
        Gate::define('delete', fn () => true);
        $deleted = [];
        LookupComment::deleted(function ($record) use (&$deleted): void {
            $deleted[] = $record->slug;
        });
        LookupComment::deleting(fn ($record) => $record->body === 'Veto' ? false : null);
        $this->child('veto', ['body' => 'Veto']);
        $this->post($this->url('/_actions/delete'), $this->invocation('detail', 'veto'))->assertRedirect($this->url('/veto'))->assertSessionHasErrors('_action', errorBag: 'laraloopAction');
        $this->assertSame([], $deleted);
        foreach (['index', 'detail', 'edit'] as $page) {
            $child = $this->child($page);
            $this->post($this->url('/_actions/delete'), $this->invocation($page, $page))->assertRedirect($page === 'index' ? $this->url().'?filters=%5B%5D&page=2&sort=-body&per_page=10' : $this->url());
            $this->assertNull($child->fresh());
        }
        $this->assertSame(['index', 'detail', 'edit'], $deleted);
    }

    public function test_soft_deleted_state_precedes_denial_and_active_only_resolution_preserves_host_constraints(): void
    {
        $active = $this->child('active');
        $trashed = $this->child('trashed', ['deleted_at' => now()]);
        $foreign = $this->child('foreign', ['parent_title' => '0008', 'deleted_at' => now()]);
        $custom = $this->command('custom')->authorize('update')->disabledWhenUnauthorized();
        RelatedResource::$rows = RelatedResource::$detail = [ViewAction::make(), EditAction::make(), DeleteAction::make()->disabledWhenUnauthorized(), RestoreAction::make()->disabledWhenUnauthorized(), ForceDeleteAction::make(), $custom];
        RelatedResource::$edit = [DeleteAction::make(), $custom];
        RelatedParentResource::$definitions = [HasMany::make('softComments')->resource(SoftRelatedResource::class)->table(fn ($table) => $table->filters([TrashedFilter::make()]))];
        $config = app(PanelRegistry::class)->resolveResource('tests:related', SoftRelatedResource::class);
        $config->query(fn ($q) => $q->where('tenant', 1)->withTrashed());
        Gate::define('delete', fn () => false);
        Gate::define('restore', fn () => Response::deny('Restore locked'));
        Gate::define('forceDelete', fn () => true);
        $this->page($this->url('/active', 'softComments'))->assertJsonCount(4, 'props.actions.header')->assertJsonPath('props.actions.header.2.key', 'delete')->assertJsonPath('props.actions.header.2.disabled', true);
        $this->page($this->url('/trashed', 'softComments'))->assertJsonCount(3, 'props.actions.header')->assertJsonPath('props.actions.header.0.key', 'view')->assertJsonPath('props.actions.header.1.key', 'restore')->assertJsonPath('props.actions.header.1.denial', 'Restore locked');
        foreach (['index', 'detail', 'edit'] as $page) {
            $this->prepare($this->invocation($page, 'trashed'), relation: 'softComments')->assertNotFound();
            $this->post($this->url('/_actions/prefix', 'softComments'), $this->invocation($page, 'trashed'))->assertNotFound();
        }
        $this->page($this->url('/trashed/edit', 'softComments'))->assertNotFound();
        $this->patch($this->url('/trashed', 'softComments'), ['body' => 'Attack'])->assertNotFound();
        foreach (['restore' => 'active', 'delete' => 'trashed'] as $action => $key) {
            $this->post($this->url('/_actions/'.$action, 'softComments'), $this->invocation('detail', $key))->assertSessionHasErrors(['_action' => 'No records to process.'], errorBag: 'laraloopAction');
        }
        $this->post($this->url('/_actions/restore', 'softComments'), $this->invocation('detail', 'trashed'))->assertSessionHasErrors(['_action' => 'Restore locked'], errorBag: 'laraloopAction');
        Gate::define('restore', fn () => true);
        $this->post($this->url('/_actions/restore', 'softComments'), $this->invocation('detail', 'foreign'))->assertNotFound();
        $config->query(fn ($q) => $q->whereNull('deleted_at'));
        $this->post($this->url('/_actions/restore', 'softComments'), $this->invocation('detail', 'trashed'))->assertNotFound();
        $this->assertNull($active->fresh()->deleted_at);
        $this->assertNotNull($trashed->fresh()->deleted_at);
        $this->assertNotNull($foreign->fresh()->deleted_at);
        $config->query(fn ($q) => $q->withTrashed());
        $this->prepare($this->invocation('index', 'active'), relation: 'softComments')->assertOk();
        SoftRelatedComment::where('slug', 'active')->firstOrFail()->delete();
        $this->post($this->url('/_actions/prefix', 'softComments'), $this->invocation('index', 'active'))->assertNotFound();
        $this->assertSame([], $this->calls);
    }
}
