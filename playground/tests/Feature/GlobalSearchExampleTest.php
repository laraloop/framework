<?php

namespace Tests\Feature;

use App\Laraloop\GlobalSearchPanel;
use App\Laraloop\PostResource;
use App\Laraloop\Search\SearchCommentResource;
use App\Laraloop\Search\SearchPostResource;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GlobalSearchExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_definitions_and_real_search_reuse_resources_and_the_common_query(): void
    {
        $this->withoutVite();
        $editor = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($editor);
        $post = Post::factory()->create(['user_id' => $editor->id, 'title' => 'Search draft', 'status' => 'draft', 'description' => 'Helpful description']);
        Post::factory()->create(['user_id' => $other->id, 'title' => 'Search foreign']);
        $comment = Comment::create(['user_id' => $editor->id, 'post_id' => $post->id, 'body' => 'Search comment', 'slug' => 'needle-slug-only', 'can_read' => true]);
        Comment::create(['user_id' => $editor->id, 'post_id' => $post->id, 'body' => 'Search denied', 'slug' => 'denied', 'can_read' => false]);
        $panel = GlobalSearchPanel::make();
        $this->assertNull(PostResource::make()->resource->globalSearch());
        $this->assertCount(3, $panel->resources());
        $search = SearchPostResource::make()->resource->globalSearch();
        $this->assertSame('Helpful description', $search->description($post));
        $this->assertSame(5, $search->candidateLimit());
        $this->assertSame(['body', 'slug'], SearchCommentResource::make()->resource->globalSearch()->attributes());
        $this->getJson('/search-demo/_search?q=search')->assertOk()->assertJsonCount(2, 'items')
            ->assertJsonPath('items.0.label', 'Search draft')->assertJsonPath('items.1.id', '/search-demo/comments/needle-slug-only');
        $this->getJson('/search-demo/_search?q=needle')->assertJsonCount(1, 'items')->assertJsonPath('items.0.label', $comment->body);
        $this->get('/search-demo/posts/'.$post->id)->assertOk();
        $this->get('/search-demo/comments/needle-slug-only')->assertOk();
        $this->assertSame(0, $panel->resources()[0]->newQuery(request(), index: true)->count());
        // Existing Comment Form still resolves its ordinary Post registration.
        $this->get('/search-demo/comments/create')->assertOk();
    }
}
