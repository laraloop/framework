<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HasManyActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_real_subclass_parent_inverse_and_contextual_crud_with_local_override(): void
    {
        $this->withoutVite();
        $editor = User::factory()->create();
        $parent = Post::factory()->create(['user_id' => $editor->id, 'title' => 'Parent key', 'status' => 'published']);
        $before = $parent->fresh()->toArray();
        $this->actingAs($editor);
        $base = '/admin/related-posts/Parent%20key/comments';
        $this->get($base.'/create')->assertOk()->assertInertia(fn (Assert $page) => $page->component('ResourceForm', false)
            ->where('form.values.post', (string) $parent->id)->where('form.schema.0.schema.1.schema.0.props.isDisabled', true));
        $this->post($base, ['body' => 'Contextual', 'post' => '999', 'post_id' => 999])->assertRedirect($base);
        $child = Comment::sole();
        $this->assertSame($parent->id, $child->post_id);
        $this->assertFalse($child->approved); // Local approved WHERE does not become a write default.
        $this->assertSame($before, $parent->fresh()->toArray());
        $this->get($base.'/'.$child->slug)->assertNotFound();
        $child->update(['approved' => true]);
        $this->get($base)->assertInertia(fn (Assert $page) => $page->where('relation.actions.0.key', 'create')->where('table.rows.0.actions.0.key', 'view')->where('table.rows.0.actions.1.key', 'edit'));
        $this->get($base.'/'.$child->slug)->assertOk();
        $this->patch($base.'/'.$child->slug, ['body' => 'Updated', 'post' => '999'])->assertRedirect($base);
        $this->assertSame($parent->id, $child->fresh()->post_id);
        $parent->update(['is_featured' => true]);
        $this->get($base.'/create')->assertForbidden();
        $this->post('/admin/comments', ['body' => 'Denied ordinary', 'post' => (string) $parent->id])->assertSessionHasErrors('post', errorBag: 'laraloopResource');
        $this->patch($base.'/'.$child->slug, ['body' => 'Still linked'])->assertRedirect();
        $child->update(['approved' => false]);
        $this->get('/admin/related-posts/Parent%20key/unreviewedComments')->assertInertia(fn (Assert $page) => $page->where('relation.actions', [])->has('table.rows.0.actions', 1)->where('table.rows.0.actions.0.key', 'view'));
    }
}
