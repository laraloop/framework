<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Auth\Access\Response;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Laraloop\Actions\Action;
use Laraloop\Actions\AssociateAction;
use Laraloop\Actions\DissociateAction;
use Laraloop\Forms\Form;
use Laraloop\Tables\Columns\FileColumn;
use Laraloop\Tables\Filters\BooleanFilter;
use Laraloop\Tests\Fixtures\AttachNameColumn;
use Laraloop\Tests\Fixtures\HasManyAssociationsTestCase;
use Laraloop\Tests\Fixtures\LookupComment;
use Laraloop\Tests\Fixtures\RelatedParentResource;

class AssociateActionTest extends HasManyAssociationsTestCase
{
    public function test_catalog_uses_common_and_action_query_without_index_or_related_scope(): void
    {
        foreach (range(1, 23) as $i) {
            $this->child(sprintf('%02d', $i), ['parent_title' => $i % 2 ? 'other' : null]);
        }
        $this->child('current', ['parent_title' => '0007']);
        $this->child('private', ['tenant' => 9]);
        $this->child('blocked');
        $this->child('filtered'); // Related scope does not restrict new candidates.
        $this->candidates()->assertOk()->assertJsonPath('table.pagination.total', 24)->assertJsonCount(10, 'table.rows')->assertJsonPath('table.rows.0.key', 'route-01');
        $this->candidates(['page' => 2])->assertOk()->assertJsonPath('table.rows.0.key', 'route-11');
        $filters = [['field' => '__search', 'operator' => 'contains', 'value' => ['type' => 'string', 'value' => 'filtered']]];
        $this->candidates(['filters' => json_encode($filters)])->assertJsonPath('table.pagination.total', 1);
        foreach ([['sort' => ''], ['filters' => 'invalid'], ['unknown' => 'value']] as $query) {
            $this->candidates($query)->assertUnprocessable();
        }
        $props = $this->page($this->url())->assertOk()->json('props');
        $this->assertSame('record-picker', $props['relation']['actions'][0]['behavior']['kind']);
        $this->assertStringContainsString('reassigned', $props['relation']['actions'][0]['behavior']['dialog']['description']);
        $this->configure(AssociateAction::make());
        $this->candidates()->assertOk()->assertJsonStructure(['table' => ['rows' => [['cells' => ['__record_title']]]]]);
    }

    public function test_updates_use_persisted_foreign_keys_native_local_keys_events_and_no_resource_hooks(): void
    {
        $a = $this->child('a');
        $b = $this->child('b', ['parent_title' => 'other']);
        LookupComment::addGlobalScope('hidden', fn ($q) => $q->whereRaw('0=1'));
        $seen = [];
        $saved = [];
        $allowUpdate = true;
        Gate::before(function ($user, $ability, $arguments) use (&$seen, &$allowUpdate) {
            if (in_array($ability, ['create', 'delete', 'runAction'], true)) {
                return false;
            }
            if ($ability !== 'update') {
                return null;
            }
            if (! $allowUpdate) {
                return false;
            }
            $record = $arguments[0];
            $seen[$record->slug] = $record->parent_title;
            $this->assertTrue($record->relationLoaded('post'));
            $this->assertNotNull($record->post_count);
            $this->assertSame(0, LookupComment::withoutGlobalScopes()->where('parent_title', '0007')->count());

            return true;
        });
        foreach (['create', 'delete', 'runAction'] as $ability) {
            $this->assertTrue(Gate::denies($ability, $ability === 'create' ? LookupComment::class : $a));
        }
        LookupComment::saved(function ($record) use (&$saved) {
            $saved[] = $record->slug;
        });
        $this->associate(['route-a', 'route-b'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(['route-a' => null, 'route-b' => 'other'], $seen);
        $this->assertSame(['route-a', 'route-b'], $saved);
        $this->assertSame(['0007', '0007'], LookupComment::withoutGlobalScopes()->orderBy('id')->pluck('parent_title')->all());
        $this->assertSame(2, DB::table('posts')->count());
        $allowUpdate = false;
        $this->associate(['route-a'])->assertSessionHasNoErrors();
        $this->assertCount(2, $saved); // Already assigned and still admissible: no update/save.
    }

    public function test_invalid_denied_or_no_longer_eligible_selection_is_atomic(): void
    {
        $a = $this->child('a');
        $this->child('private', ['tenant' => 9]);
        $this->child('blocked');
        foreach ([[], null, 'route-a', [1], ['route-a', 'route-a'], ['route-a', 'missing'], ['route-a', 'route-private'], ['route-a', 'route-blocked']] as $keys) {
            $this->associate($keys)->assertSessionHasErrorsIn('laraloopAction');
            $this->assertNull($a->fresh()->parent_title);
        }
        $this->child('b');
        Gate::before(fn ($u, $ability, $arguments) => $ability === 'update' ? $arguments[0]->body !== 'b' : null);
        $this->associate(['route-a', 'route-b'])->assertSessionHasErrorsIn('laraloopAction', 'recordKeys');
        $this->assertSame(0, LookupComment::whereNotNull('parent_title')->count());
        $this->configure(AssociateAction::make()->query(fn ($q) => $q->whereNull('parent_title')));
        $a->update(['parent_title' => '0007']);
        $this->associate(['route-a'])->assertSessionHasErrorsIn('laraloopAction', 'recordKeys');
    }

    public function test_context_and_addition_are_rechecked_in_presentation_get_files_and_submit(): void
    {
        config(['filesystems.disks.uploads' => ['driver' => 'local']]);
        Storage::fake('uploads');
        Storage::disk('uploads')->put('a.txt', 'Candidate');
        $this->child('a', ['document' => 'a.txt']);
        $this->configure(AssociateAction::make()->table($this->picker()->columns([FileColumn::make('document')->disk('uploads'), AttachNameColumn::make('body')])));
        $data = $this->candidates()->assertOk();
        $data->assertJsonPath('table.columns.1.type', 'test:attach-name');
        $url = $data->json('table.rows.0.cells.document.downloadUrl');
        $this->get($url)->assertDownload('a.txt');
        $this->get(str_replace('/document/', '/undeclared/', $url))->assertNotFound();
        $canView = false;
        Gate::before(function ($u, $ability, $arguments) use (&$canView) {
            return $ability === 'view' && $arguments[0] instanceof LookupComment ? $canView : null;
        });
        $this->get($url)->assertForbidden();
        $canView = true;
        Gate::define('addLookupComment', fn () => Response::deny('Association closed'));
        $this->page($this->url())->assertJsonPath('props.relation.actions', []);
        $this->candidates()->assertForbidden();
        $this->get($url)->assertForbidden();
        $this->associate(['route-a'])->assertSessionHasErrorsIn('laraloopAction', '_action');
        Gate::define('addLookupComment', fn () => true);
        foreach ([['panel' => false], ['view_posts' => false], ['read_posts' => false], ['view_comments' => false]] as $flags) {
            $this->actingAs($this->user($flags));
            $this->candidates()->assertForbidden();
            $this->associate(['route-a'])->assertForbidden();
        }
        $this->assertNull(LookupComment::sole()->parent_title);
    }

    public function test_active_limit_even_when_host_includes_trashed(): void
    {
        $this->child('active');
        $this->child('deleted', ['deleted_at' => now()]);
        $this->configure(AssociateAction::make()->query(fn ($q) => $q->withTrashed()), soft: true);
        $this->candidates()->assertOk()->assertJsonPath('table.pagination.total', 1);
        $this->associate(['route-active', 'route-deleted'])->assertSessionHasErrorsIn('laraloopAction', 'recordKeys');
        $this->assertNull(LookupComment::where('slug', 'route-active')->value('parent_title'));
    }

    public function test_save_veto_and_sql_exception_roll_back_prior_model_writes(): void
    {
        $this->child('a');
        $this->child('b');
        LookupComment::saving(fn ($record) => $record->body === 'b' ? false : null);
        $this->associate(['route-a', 'route-b'])->assertSessionHasErrorsIn('laraloopAction', '_action');
        $this->assertSame(0, LookupComment::whereNotNull('parent_title')->count());
        LookupComment::flushEventListeners();
        DB::statement("CREATE TRIGGER fail_associate BEFORE UPDATE ON lookup_comments WHEN NEW.body = 'b' BEGIN SELECT RAISE(ABORT, 'test failure'); END");
        $this->withoutExceptionHandling();
        try {
            $this->associate(['route-a', 'route-b']);
            $this->fail('Expected SQL error');
        } catch (QueryException) {
        }
        $this->assertSame(0, LookupComment::whereNotNull('parent_title')->count());
    }

    public function test_configuration_guards_and_no_generic_standalone_extension(): void
    {
        foreach ([AssociateAction::make()->action(fn () => null), AssociateAction::make()->form(Form::make()), AssociateAction::make()->queue(), AssociateAction::make()->authorize('update'), DissociateAction::make()->authorize('delete')] as $action) {
            try {
                Action::definitions([$action], $action instanceof AssociateAction ? 'Table.standaloneActions' : 'Table.rowActions');
                $this->fail('Invalid configuration');
            } catch (\InvalidArgumentException) {
            }
        }
        foreach ([[AssociateAction::make(), 'Table.rowActions'], [DissociateAction::make(), 'Detail.actions'], [DissociateAction::make(), 'Table.standaloneActions']] as [$action,$group]) {
            try {
                Action::definitions([$action], $group);
                $this->fail('Invalid group');
            } catch (\InvalidArgumentException) {
            }
        }
        try {
            AssociateAction::make()->table($this->picker()->filters([BooleanFilter::make('approved')]));
            $this->fail('Unsupported picker');
        } catch (\InvalidArgumentException) {
        }
        foreach ([AssociateAction::make(), DissociateAction::make()] as $action) {
            try {
                $action->assertContext(null);
                $this->fail('Missing relation');
            } catch (\InvalidArgumentException) {
            }
        }
        RelatedParentResource::$definitions[0]->table($this->picker()->standaloneActions([Action::make('associate')->authorize('update')->action(fn () => null)]));
        $this->candidates()->assertNotFound();
        $this->associate(['route-a'])->assertNotFound();
        $this->page($this->url())->assertJsonPath('props.relation.actions', []);
    }
}
