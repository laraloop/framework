<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Inertia;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DynamicActionsTest extends TestCase
{
    use RefreshDatabase;

    private function invocation(string $key, string $page = 'index'): array
    {
        return ['target' => ['kind' => 'record', 'recordKey' => $key], 'origin' => ['page' => $page, ...($page === 'index' ? ['query' => ['filters' => '[]', 'page' => 1]] : [])]];
    }

    public function test_post_toggles_and_optional_date_form_use_public_api_and_persisted_state(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $this->actingAs($user);
        $post = Post::factory()->create(['user_id' => $user->id, 'title' => 'Original', 'status' => 'draft', 'is_featured' => false]);
        $input = $this->invocation((string) $post->id);
        $this->get('/admin/posts')->assertInertia(fn (Assert $page) => $page->where('table.rows.0.actions.2.label', 'Feature')->where('table.rows.0.actions.3.label', 'Publish'));
        $this->post('/admin/posts/_actions/feature', $input)->assertRedirect();
        $this->assertTrue($post->fresh()->is_featured);
        $this->get('/admin/posts')->assertInertia(fn (Assert $page) => $page->where('table.rows.0.actions.2.label', 'Unfeature')->where('table.rows.0.actions.3.disabled', true));
        $this->post('/admin/posts/_actions/feature', $input)->assertRedirect();
        $this->assertFalse($post->fresh()->is_featured);
        $this->getJson('/admin/posts/_actions/publish/form?'.http_build_query($input))->assertOk()->assertJsonPath('dialog.confirmLabel', 'Publish');
        $this->post('/admin/posts/_actions/publish', $input)->assertSessionHasErrors('published_on', errorBag: 'laraloopAction');
        $edit = $this->invocation((string) $post->id, 'edit');
        $this->post('/admin/posts/_actions/publish', [...$edit, 'data' => ['published_on' => '2026-10-28', 'title' => 'Unsaved']])->assertRedirect('/admin/posts/'.$post->id.'/edit');
        $this->assertSame('Original', $post->fresh()->title);
        $this->assertSame('published', $post->fresh()->status);
        $this->getJson('/admin/posts/_actions/publish/form?'.http_build_query($edit))->assertOk()->assertJsonPath('form', null)->assertJsonPath('dialog.confirmLabel', 'Unpublish');
        $this->get('/admin/posts/'.$post->id)->assertInertia(fn (Assert $page) => $page->where('actions.header.2.label', 'Unpublish')->where('actions.header.2.icon', 'app:unpublish')->where('actions.header.2.behavior.formUrl', null));
        $this->post('/admin/posts/_actions/publish', [...$edit, 'data' => ['published_on' => 'invalid']])->assertRedirect();
        $this->assertSame('draft', $post->fresh()->status);
        $this->assertNull($post->fresh()->published_on);
        $user->update(['can_manage_posts' => false]);
        $this->post('/admin/posts/_actions/feature', $input)->assertSessionHasErrors('_action', errorBag: 'laraloopAction');
        $this->assertFalse($post->fresh()->is_featured);
    }

    public function test_comment_toggle_reuses_related_row_detail_edit_without_changing_visibility(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $this->actingAs($user);
        $parent = Post::factory()->create(['user_id' => $user->id, 'title' => 'Dynamic parent', 'status' => 'published', 'is_featured' => false]);
        $child = Comment::forceCreate(['post_id' => $parent->id, 'user_id' => $user->id, 'slug' => 'toggle', 'body' => 'Original comment', 'approved' => false, 'can_read' => true]);
        $url = '/admin/related-table-posts/Dynamic%20parent/comments';
        foreach (['index', 'detail', 'edit'] as $page) {
            $before = $child->fresh()->approved;
            $this->post($url.'/_actions/approve', $this->invocation('toggle', $page))->assertRedirect();
            $this->assertSame(! $before, $child->fresh()->approved);
            $this->assertTrue($child->fresh()->can_read);
        }
        $this->get('/admin/related-table-posts/Dynamic%20parent/unreviewedComments')->assertInertia(fn (Assert $page) => $page->has('relation.bulkActions', 0));
        $this->post('/admin/related-table-posts/Dynamic%20parent/unreviewedComments/_actions/approve', $this->invocation('toggle'))->assertNotFound();
    }

    public function test_bulk_publication_distinguishes_inapplicable_and_applicable_denied_records(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $draft = Post::factory()->create(['user_id' => $user->id, 'status' => 'draft', 'is_featured' => false]);
        $denied = Post::factory()->create(['user_id' => $user->id, 'status' => 'draft', 'is_featured' => true]);
        $published = Post::factory()->create(['user_id' => $user->id, 'status' => 'published', 'is_featured' => false]);
        $input = ['target' => ['kind' => 'bulk', 'selection' => ['mode' => 'all', 'excluded' => []]], 'origin' => ['page' => 'index', 'query' => ['filters' => '[]', 'page' => 1]]];
        $this->post('/admin/posts/_actions/publish-all-selected', $input)->assertSessionHasErrors('_action', errorBag: 'laraloopAction');
        $this->assertSame('draft', $draft->fresh()->status);
        $this->post('/admin/posts/_actions/publish-many', $input)->assertRedirect();
        $this->assertSame('published', $draft->fresh()->status);
        $this->assertSame('draft', $denied->fresh()->status);
        $this->assertSame('1 records excluded by authorization.', Inertia::getFlashed()['laraloop']['banner']['message']);
        $this->post('/admin/posts/_actions/unpublish-selected', $input)->assertRedirect();
        $this->assertSame('draft', $draft->fresh()->status);
        $this->assertSame('draft', $published->fresh()->status);
        $this->post('/admin/posts/_actions/unpublish-selected', $input)->assertSessionHasErrors(['_action' => 'No records to process.'], errorBag: 'laraloopAction');
    }
}
