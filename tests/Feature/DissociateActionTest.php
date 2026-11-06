<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Laraloop\Actions\DissociateAction;
use Laraloop\Tests\Fixtures\HasManyAssociationsTestCase;
use Laraloop\Tests\Fixtures\LookupComment;

class DissociateActionTest extends HasManyAssociationsTestCase
{
    public function test_single_and_global_with_exclusions_keep_records_other_parents_and_native_scope(): void
    {
        $this->child('a', ['parent_title' => '0007']);
        $this->child('b', ['parent_title' => '0007']);
        $this->child('c', ['parent_title' => '0007']);
        $this->child('other', ['parent_title' => 'other']);
        $this->child('filtered', ['parent_title' => '0007']);
        $this->child('private', ['parent_title' => '0007', 'tenant' => 9]);
        $this->dissociate(['kind' => 'record', 'recordKey' => 'route-a'])->assertSessionHasNoErrors()->assertRedirect();
        $this->dissociate(['kind' => 'bulk', 'selection' => ['mode' => 'all', 'excluded' => ['route-c']]])->assertSessionHasNoErrors();
        $this->assertSame(['a' => null, 'b' => null, 'c' => '0007', 'other' => 'other', 'filtered' => '0007', 'private' => '0007'], LookupComment::orderBy('id')->pluck('parent_title', 'body')->all());
        $this->assertSame(6, LookupComment::count());
    }

    public function test_explicit_foreign_keys_and_local_criteria_remain_inaccessible_even_with_skip(): void
    {
        $this->child('a', ['parent_title' => '0007']);
        $this->child('other', ['parent_title' => 'other']);
        $this->child('filtered', ['parent_title' => '0007']);
        $this->configure(dissociate: DissociateAction::make()->skipUnauthorizedRecords());
        foreach (['route-other', 'route-filtered', 'missing'] as $key) {
            $this->dissociate(['kind' => 'record', 'recordKey' => $key])->assertNotFound();
            $this->dissociate(['kind' => 'bulk', 'selection' => ['mode' => 'ids', 'ids' => ['route-a', $key]]])->assertNotFound();
        }
        $filters = [['field' => '__search', 'operator' => 'contains', 'value' => ['type' => 'string', 'value' => 'not-found']]];
        $this->dissociate(['kind' => 'bulk', 'selection' => ['mode' => 'ids', 'ids' => ['route-a']]], ['filters' => json_encode($filters)])->assertNotFound();
        $this->assertSame('0007', LookupComment::where('body', 'a')->value('parent_title'));
    }

    public function test_update_is_explicit_preflighted_and_skip_uses_existing_feedback(): void
    {
        $this->child('a', ['parent_title' => '0007']);
        $this->child('b', ['parent_title' => '0007']);
        $seen = [];
        Gate::before(function ($u, $ability, $arguments) use (&$seen) {
            if ($ability !== 'update') {
                return null;
            }$r = $arguments[0];
            $seen[] = $r->parent_title;

            return $r->body === 'a';
        });
        Gate::define('runAction', fn () => true);
        Gate::define('delete', fn () => true);
        $target = ['kind' => 'bulk', 'selection' => ['mode' => 'ids', 'ids' => ['route-a', 'route-b']]];
        $this->dissociate($target)->assertSessionHasErrorsIn('laraloopAction', '_action');
        $this->assertSame(['0007', '0007'], $seen);
        $this->assertSame(2, LookupComment::where('parent_title', '0007')->count());
        $this->dissociate(['kind' => 'record', 'recordKey' => 'route-b'])->assertSessionHasErrorsIn('laraloopAction', '_action');
        $this->configure(dissociate: DissociateAction::make()->skipUnauthorizedRecords());
        $this->page($this->url())->assertJsonPath('props.table.rows.1.actions.0.disabled', true);
        $this->dissociate($target)->assertSessionHasNoErrors();
        $this->assertNull(LookupComment::where('body', 'a')->value('parent_title'));
        $this->assertSame('0007', LookupComment::where('body', 'b')->value('parent_title'));
        $this->dissociate(['kind' => 'bulk', 'selection' => ['mode' => 'all', 'excluded' => []]])->assertSessionHasErrors(['_action' => __('laraloop::messages.no_authorized_records')], errorBag: 'laraloopAction');
    }

    public function test_trashed_are_not_applicable_even_in_an_explicitly_visible_dataset(): void
    {
        $this->child('active', ['parent_title' => '0007']);
        $this->child('deleted', ['parent_title' => '0007', 'deleted_at' => now()]);
        $this->configure(soft: true);
        $this->page($this->url())->assertJsonPath('props.table.rows.1.actions', []);
        $this->dissociate(['kind' => 'record', 'recordKey' => 'route-deleted'])->assertNotFound();
        $this->dissociate(['kind' => 'bulk', 'selection' => ['mode' => 'all', 'excluded' => []]])->assertSessionHasNoErrors();
        $this->assertSame('0007', LookupComment::where('body', 'deleted')->value('parent_title'));
        $this->assertNull(LookupComment::where('body', 'active')->value('parent_title'));
    }

    public function test_model_events_veto_and_exceptions_roll_back_without_deleting_records(): void
    {
        $this->child('a', ['parent_title' => '0007']);
        $this->child('b', ['parent_title' => '0007']);
        $saved = [];
        LookupComment::saved(function ($r) use (&$saved) {
            $saved[] = $r->slug;
        });
        LookupComment::saving(fn ($r) => $r->body === 'b' ? false : null);
        $target = ['kind' => 'bulk', 'selection' => ['mode' => 'all', 'excluded' => []]];
        $this->dissociate($target)->assertSessionHasErrorsIn('laraloopAction', '_action');
        $this->assertSame(['route-a'], $saved);
        $this->assertSame(2, LookupComment::where('parent_title', '0007')->count());
        LookupComment::flushEventListeners();
        DB::statement("CREATE TRIGGER fail_dissociate BEFORE UPDATE ON lookup_comments WHEN NEW.body = 'b' BEGIN SELECT RAISE(ABORT, 'test failure'); END");
        $this->withoutExceptionHandling();
        try {
            $this->dissociate($target);
            $this->fail('Expected failure');
        } catch (QueryException) {
        }
        $this->assertSame(2, LookupComment::where('parent_title', '0007')->count());
    }
}
