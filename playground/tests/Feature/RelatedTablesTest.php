<?php

namespace Tests\Feature;

use App\Laraloop\NoteResource;
use App\Models\Comment;
use App\Models\Note;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Laraloop\Panels\PanelRegistry;
use Tests\TestCase;

class RelatedTablesTest extends TestCase
{
    use RefreshDatabase;

    private function filter(string $state): string
    {
        return json_encode([['field' => 'trashed', 'operator' => 'is', 'value' => ['type' => 'enum', 'value' => $state]]]);
    }

    public function test_public_scenario_full_table_override_and_custom_bulk_return(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $this->actingAs($user);
        $post = Post::factory()->create(['user_id' => $user->id, 'title' => 'Related A', 'status' => 'published', 'is_featured' => false]);
        $comment = Comment::forceCreate(['user_id' => $user->id, 'post_id' => $post->id, 'body' => 'Comment', 'approved' => true, 'can_read' => true]);
        $url = '/admin/related-table-posts/Related%20A/comments';
        $this->get($url)->assertInertia(fn (Assert $page) => $page->has('relation.bulkActions', 2)->has('tableQuery.config.fields', 2)->where('table.pagination.total', 1));
        $this->get('/admin/related-table-posts/Related%20A/unreviewedComments')->assertInertia(fn (Assert $page) => $page->has('relation.bulkActions', 0)->has('tableQuery.config.fields', 0)->has('relation.actions', 0));
        $payload = ['target' => ['kind' => 'bulk', 'selection' => ['mode' => 'all', 'excluded' => []]], 'origin' => ['page' => 'index', 'query' => ['filters' => '[]', 'page' => 1]], 'data' => ['prefix' => 'Reviewed']];
        $this->post($url.'/_actions/prefix-selected', $payload)->assertRedirect($url.'?'.http_build_query(['filters' => '[]', 'page' => 1]));
        $this->assertSame('Reviewed Comment', $comment->fresh()->body);
        $this->get('/admin/moderation')->assertNotFound();
        $this->get('/admin/comments')->assertInertia(fn (Assert $page) => $page->where('table.pagination.total', 0));
    }

    public function test_related_soft_deletion_cycles_scopes_applicability_policy_and_native_events(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $this->actingAs($user);
        $parent = Post::factory()->create(['user_id' => $user->id, 'title' => 'Notes parent']);
        $other = Post::factory()->create(['user_id' => $user->id]);
        $active = Note::forceCreate(['title' => 'Active', 'user_id' => $user->id, 'post_id' => $parent->id]);
        $trashed = Note::forceCreate(['title' => 'Trashed', 'user_id' => $user->id, 'post_id' => $parent->id, 'deleted_at' => now()]);
        $foreign = Note::forceCreate(['title' => 'Foreign', 'user_id' => $user->id, 'post_id' => $other->id, 'deleted_at' => now()]);
        Note::forceCreate(['title' => 'Hidden', 'user_id' => $user->id, 'post_id' => $parent->id]);
        Note::addGlobalScope('visible', fn ($q) => $q->where('title', '!=', 'Hidden'));
        $url = '/admin/related-table-posts/Notes%20parent/notes';
        foreach (['active' => 1, 'trashed' => 1, 'all' => 2] as $state => $count) {
            $this->get($url.'?'.http_build_query(['filters' => $this->filter($state)]))->assertOk()->assertInertia(fn (Assert $page) => $page->where('table.pagination.total', $count)->has('relation.bulkActions', 3));
        }
        $this->get($url.'/'.$trashed->id)->assertOk()->assertInertia(fn (Assert $page) => $page->has('actions.header', 0)->where('links.back.url', $url));
        $config = app(PanelRegistry::class)->resolveResource('app:panel:admin', NoteResource::class);
        $config->query(fn ($q) => $q->withTrashed()->where('user_id', $user->id));
        $this->get($url.'/'.$trashed->id.'/edit')->assertNotFound();
        $this->patch($url.'/'.$trashed->id, ['title' => 'Attack'])->assertNotFound();
        $this->get($url.'/'.$foreign->id)->assertNotFound();
        $payload = ['target' => ['kind' => 'bulk', 'selection' => ['mode' => 'all', 'excluded' => []]], 'origin' => ['page' => 'index', 'query' => ['filters' => $this->filter('all'), 'page' => 1]]];
        $events = [];
        Note::restored(function ($record) use (&$events) {
            $events[] = ['restored', $record->id];
        });
        Note::deleted(function ($record) use (&$events) {
            $events[] = ['deleted', $record->id];
        });
        Note::forceDeleted(function ($record) use (&$events) {
            $events[] = ['forced', $record->id];
        });
        $this->post($url.'/_actions/restore-selected', $payload)->assertRedirect();
        $this->assertSame([['restored', $trashed->id]], $events);
        $this->assertNull($trashed->fresh()->deleted_at);
        $this->post($url.'/_actions/delete-selected', $payload)->assertRedirect();
        $this->assertSoftDeleted($active);
        $this->assertSoftDeleted($trashed);
        // Foreign keys are rejected before applicability, even for a wrong record state.
        $forged = $payload;
        $forged['target']['selection'] = ['mode' => 'ids', 'ids' => [(string) $foreign->id]];
        $this->post($url.'/_actions/delete-selected', $forged)->assertNotFound();
        $user->update(['can_manage_posts' => false]);
        foreach (['delete-selected', 'restore-selected', 'force-delete-selected'] as $action) {
            // Restore/forceDelete have subjects; Delete correctly has no applicable active subject.
            $this->post($url.'/_actions/'.$action, $payload)->assertSessionHasErrors('_action', errorBag: 'laraloopAction');
        }
        $user->update(['can_manage_posts' => true]);
        $this->post($url.'/_actions/force-delete-selected', $payload)->assertRedirect();
        $this->assertDatabaseMissing('notes', ['id' => $active->id]);
        $this->assertDatabaseMissing('notes', ['id' => $trashed->id]);
        $this->assertSoftDeleted($foreign);
        $this->assertSame(2, count(array_filter($events, fn ($e) => $e[0] === 'forced')));
        // An explicit host WHERE remains authoritative even for View of a trashed record.
        $config->query(fn ($q) => $q->whereNull('deleted_at'));
        $this->get('/admin/notes/'.$foreign->id)->assertNotFound();
    }
}
