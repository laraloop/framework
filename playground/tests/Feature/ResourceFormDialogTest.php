<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ResourceFormDialogTest extends TestCase
{
    use RefreshDatabase;

    public function test_dialog_examples_reuse_real_forms_persistence_and_page_alternatives(): void
    {
        $this->withoutVite();
        $editor = User::factory()->create();
        $this->actingAs($editor);
        $parent = Post::factory()->create(['user_id' => $editor->id, 'title' => 'Dialog parent', 'status' => 'published', 'is_featured' => false]);
        $index = '/admin/form-dialog-posts';
        $this->get($index)->assertInertia(fn (Assert $page) => $page->where('actions.header.0.behavior.kind', 'resource-form')->where('table.rows.0.actions', fn ($actions) => collect($actions)->firstWhere('key', 'edit')['behavior']['formUrl'] === $index.'/'.$parent->id.'/edit'));
        $this->get('/admin/posts')->assertInertia(fn (Assert $page) => $page->where('actions.header.0.behavior.kind', 'link'));
        $this->getJson($index.'/create')->assertJsonPath('form.schema.0.kind', 'tabs')->assertJsonPath('title', 'Create')->assertJsonPath('subtitle', null);
        $this->get($index.'/create')->assertInertia(fn (Assert $page) => $page->component('ResourceForm', false));
        $this->getJson($index.'/'.$parent->id.'/edit')->assertJsonPath('title', 'Edit')->assertJsonPath('subtitle', 'Dialog parent');
        $this->patchJson($index.'/'.$parent->id, ['title' => 'Updated parent', 'status' => 'published', 'is_featured' => false, 'published_on' => null])->assertExactJson(['saved' => true]);
        $this->assertSame('Updated parent', $parent->fresh()->title);

        $related = $index.'/'.$parent->id.'/comments';
        $this->get($related)->assertInertia(fn (Assert $page) => $page->where('relation.actions.0.behavior.formUrl', $related.'/create'));
        $this->getJson($related.'/create')->assertJsonPath('title', 'Create')->assertJsonPath('subtitle', null)->assertJsonPath('form.values.post', (string) $parent->id);
        $this->postJson($related, ['body' => 'Dialog related', 'post' => 'forged', 'user_id' => 999])->assertExactJson(['saved' => true]);
        $child = Comment::sole();
        $this->assertSame($editor->id, $child->user_id);
        $this->assertSame($parent->id, $child->post_id);
        $this->getJson($related.'/'.$child->slug.'/edit')->assertJsonMissingPath('actions')->assertJsonPath('title', 'Edit')->assertJsonPath('subtitle', 'Dialog related')->assertJsonPath('form.values.body', 'Dialog related');
        $this->patchJson($related.'/'.$child->slug, ['body' => 'Updated related', 'post' => 'forged'])->assertExactJson(['saved' => true]);
        $this->assertSame('Updated related', $child->fresh()->body);
        $this->assertSame($parent->id, $child->fresh()->post_id);
        $ordinary = '/admin/form-dialog-comments';
        $this->getJson($ordinary.'/create')->assertJsonPath('title', 'Create')->assertJsonPath('subtitle', null);
        $this->postJson($ordinary, ['body' => 'Ordinary', 'post' => (string) $parent->id])->assertExactJson(['saved' => true]);
        $this->assertSame(2, Comment::count());
        $this->get('/admin/comments/'.$child->slug.'/edit')->assertInertia(fn (Assert $page) => $page->component('ResourceForm', false)->has('actions.header'));
    }
}
