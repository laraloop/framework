<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Auth\Access\Gate as LaravelGate;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Laraloop\Actions\DeleteAction;
use Laraloop\Tests\DeletionTestCase;
use Laraloop\Tests\Fixtures\ActionResource;
use Laraloop\Tests\Fixtures\DeletionPolicy;
use Laraloop\Tests\Fixtures\DeletionRecord;
use Laraloop\Tests\Fixtures\Post;
use Laraloop\Tests\Fixtures\PostPolicy;

class RecordDeletionTest extends DeletionTestCase
{
    public function test_delete_uses_model_events_and_valid_returns_for_all_origins(): void
    {
        Gate::policy(Post::class, DeletionPolicy::class);
        ActionResource::$rows = [
            DeleteAction::make(),
        ];
        ActionResource::$detail = [
            DeleteAction::make(),
        ];
        ActionResource::$edit = [
            DeleteAction::make(),
        ];
        $ordinary = $this->record();
        $deleted = [];
        Post::deleted(function ($record) use (&$deleted) {
            $deleted[] = $record->getKey();
        });
        $this->post('/admin/actions/_actions/delete', $this->invocation((string) $ordinary->id, 'detail'))->assertRedirect('/admin/actions');
        $this->assertNull($ordinary->fresh());
        $this->assertSame([$ordinary->id], $deleted);

        $softEvents = [];
        DeletionRecord::deleted(function ($record) use (&$softEvents) {
            $this->assertTrue($record->relationLoaded('comments'));
            $this->assertSame(0, $record->comments_count);
            $softEvents[] = $record->title;
        });
        foreach (['index', 'detail', 'edit'] as $page) {
            $record = $this->deletionRecord('route-'.$page, attributes: ['status' => 'retired']);
            $this->post('/deletion/records/_actions/delete', $this->invocation($record->title, $page))
                ->assertRedirect($page === 'index' ? '/deletion/records?filters=%5B%5D&page=2&sort=title&per_page=10' : '/deletion/records');
            $this->assertNotNull(DeletionRecord::withTrashed()->withoutGlobalScope('retired')->findOrFail($record->id)->removed_at);
        }
        $this->assertSame(['route-index', 'route-detail', 'route-edit'], $softEvents);
    }

    public function test_detail_and_restore_preserve_scope_and_hide_unreachable_actions_and_relations(): void
    {
        $record = $this->deletionRecord('0007', true, ['status' => 'retired']);
        $before = $this->page('/deletion/records/0007')->assertOk()->assertJsonCount(1, 'props.recordNavigation.items');
        $this->assertSame(['restore', 'force-delete'], array_column($before->json('props.actions.header'), 'key'));
        $before->assertJsonPath('props.actions.header.0.destructive', false)->assertJsonPath('props.actions.header.1.destructive', true);
        $this->assertStringContainsString('cannot be undone', $before->json('props.actions.header.1.behavior.dialog.description'));
        foreach (['records', 'inclusive'] as $registration) {
            $this->page('/deletion/'.$registration.'/0007/edit')->assertNotFound();
            $this->patch('/deletion/'.$registration.'/0007', ['title' => 'attack'])->assertNotFound();
            $this->post('/deletion/'.$registration.'/_actions/custom', $this->invocation('0007'))->assertNotFound();
            $this->post('/deletion/'.$registration.'/_actions/force-delete', $this->invocation('0007', 'edit'))->assertNotFound();
        }
        $this->page('/deletion/records/0007/comments')->assertNotFound();
        $this->getJson('/deletion/records/0007/comments/_actions/custom/form?'.http_build_query($this->invocation('child')))->assertNotFound();
        $this->post('/deletion/records/0007/comments/_actions/custom', $this->invocation('child'))->assertNotFound();
        $restored = [];
        DeletionRecord::restored(function ($model) use (&$restored) {
            $this->assertTrue($model->relationLoaded('comments'));
            $this->assertSame(0, $model->comments_count);
            $restored[] = $model->title;
        });
        $this->post('/deletion/records/_actions/restore', $this->invocation('0007', 'detail'))->assertRedirect('/deletion/records/0007');
        $this->assertSame(['0007'], $restored);
        $this->assertNull($record->fresh()->removed_at);
        $after = $this->page('/deletion/records/0007')->assertOk()->assertJsonCount(2, 'props.recordNavigation.items');
        $this->assertSame(['edit', 'delete', 'custom'], array_column($after->json('props.actions.header'), 'key'));
        $this->page('/deletion/records/0007/edit')->assertOk();
    }

    public function test_applicability_is_rechecked_before_policy_without_success(): void
    {
        $this->deletionRecord('active');
        $this->deletionRecord('trashed', true);
        $calls = [];
        Gate::before(function ($user, $ability) use (&$calls) {
            if (in_array($ability, ['delete', 'restore', 'forceDelete'])) {
                $calls[] = $ability;
            }
        });
        foreach ([['restore', 'active'], ['force-delete', 'active'], ['delete', 'trashed']] as [$action, $key]) {
            $this->post('/deletion/records/_actions/'.$action, $this->invocation($key))
                ->assertSessionHasErrors(['_action' => 'No records to process.'], errorBag: 'laraloopAction');
            $this->assertArrayNotHasKey('laraloop', Inertia::getFlashed());
        }
        $this->assertSame([], $calls);
        $this->assertSame(2, DeletionRecord::withTrashed()->count());
        $this->assertSame(1, DeletionRecord::count());
    }

    public function test_force_delete_is_distinct_and_uses_native_events(): void
    {
        $record = $this->deletionRecord('permanent', true);
        $this->actingAs($this->user(['force_records' => false]));
        $this->post('/deletion/records/_actions/force-delete', $this->invocation('permanent', 'detail'))->assertSessionHasErrors('_action', errorBag: 'laraloopAction');
        $this->assertNotNull($record->fresh());
        $this->actingAs($this->user());
        $events = [];
        DeletionRecord::forceDeleting(function ($record) use (&$events) {
            $events[] = 'before:'.$record->title;
        });
        DeletionRecord::forceDeleted(function ($record) use (&$events) {
            $events[] = 'after:'.$record->title;
        });
        $this->post('/deletion/records/_actions/force-delete', $this->invocation('permanent', 'detail'))->assertRedirect('/deletion/records');
        $this->assertSame(['before:permanent', 'after:permanent'], $events);
        $this->assertSame(0, DeletionRecord::withTrashed()->count());
    }

    public function test_policies_scope_and_origin_are_enforced_on_direct_requests(): void
    {
        $this->deletionRecord('active');
        $this->deletionRecord('trashed', true);
        $this->deletionRecord('foreign', true, ['user_id' => 9]);
        $this->deletionRecord('hidden-scope', true, ['is_featured' => true]);
        foreach (['foreign', 'hidden-scope'] as $key) {
            $this->page('/deletion/records/'.$key)->assertNotFound();
            $this->post('/deletion/records/_actions/restore', $this->invocation($key))->assertNotFound();
            $this->post('/deletion/records/_actions/force-delete', $this->invocation($key))->assertNotFound();
        }
        foreach ([['delete', 'active', 'delete_records'], ['restore', 'trashed', 'restore_records'], ['force-delete', 'trashed', 'force_records']] as [$action, $key, $permission]) {
            $this->actingAs($this->user([$permission => false]));
            $this->post('/deletion/records/_actions/'.$action, $this->invocation($key))->assertSessionHasErrors('_action', errorBag: 'laraloopAction');
        }
        $this->actingAs($this->user(['read_posts' => false]));
        $this->page('/deletion/records/trashed')->assertForbidden();
        $this->post('/deletion/records/_actions/restore', $this->invocation('trashed', 'detail'))->assertForbidden();
        $this->actingAs($this->user(['manage_posts' => false]));
        $this->post('/deletion/records/_actions/delete', $this->invocation('active', 'edit'))->assertForbidden();
        $this->actingAs($this->user(['view_posts' => false]));
        $this->post('/deletion/records/_actions/delete', $this->invocation('active'))->assertForbidden();
        $this->actingAs($this->user(['panel' => false]));
        $this->post('/deletion/records/_actions/delete', $this->invocation('active'))->assertForbidden();
        $this->assertSame(2, DeletionRecord::withTrashed()->where('user_id', 1)->count());
    }

    public function test_missing_policy_or_method_denies_and_gate_hooks_remain_effective(): void
    {
        $this->deletionRecord('active');
        $this->deletionRecord('trashed', true);
        Gate::swap(new LaravelGate(app(), fn () => $this->user()));
        Gate::define('accessLaraloopPanel', fn () => true);
        $this->post('/deletion/records/_actions/delete', $this->invocation('active'))->assertForbidden();
        Gate::policy(DeletionRecord::class, PostPolicy::class);
        foreach ([['delete', 'active'], ['restore', 'trashed'], ['force-delete', 'trashed']] as [$action,$key]) {
            $this->post('/deletion/records/_actions/'.$action, $this->invocation($key))->assertSessionHasErrors('_action', errorBag: 'laraloopAction');
        }
        Gate::before(fn ($user, $ability) => $ability === 'restore' ? true : null);
        $this->post('/deletion/records/_actions/restore', $this->invocation('trashed'))->assertSessionDoesntHaveErrors(errorBag: 'laraloopAction');
        $this->assertSame(2, DeletionRecord::count());
    }

    public function test_model_veto_and_exception_never_produce_success(): void
    {
        $active = $this->deletionRecord('active');
        $trashed = $this->deletionRecord('trashed', true);
        foreach (['deleting', 'restoring', 'forceDeleting'] as $event) {
            DeletionRecord::{$event}(fn () => false);
        }
        foreach ([['delete', 'active'], ['restore', 'trashed'], ['force-delete', 'trashed']] as [$action,$key]) {
            $this->post('/deletion/records/_actions/'.$action, $this->invocation($key))->assertSessionHasErrors(['_action' => 'Operation was not completed.'], errorBag: 'laraloopAction');
            $this->assertArrayNotHasKey('laraloop', Inertia::getFlashed());
        }
        $this->assertNull($active->fresh()->removed_at);
        $this->assertNotNull($trashed->fresh()->removed_at);
        DeletionRecord::flushEventListeners();
        DeletionRecord::deleting(function () {
            throw new \RuntimeException('Observer failed');
        });
        $this->post('/deletion/records/_actions/delete', $this->invocation('active'))->assertServerError();
        $this->assertArrayNotHasKey('laraloop', Inertia::getFlashed());
        $this->assertNull($active->fresh()->removed_at);
    }
}
