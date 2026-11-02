<?php

namespace Tests\Feature;

use App\Laraloop\Panels\Demo\GlobalSearchPanel;
use App\Laraloop\Resources\Posts\PostResource;
use App\Laraloop\Resources\Search\SearchCommentResource;
use App\Laraloop\Resources\Search\SearchPostResource;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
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
        $this->get('/search-demo/dashboard')
            ->assertOk()->assertInertia(fn (Assert $page) => $page->where('panel.icon', 'laraloop:layout-panel-left')
            ->where('panel.navigation.0.label', 'Dashboard')
            ->where('panel.navigation.1.label', 'Content')
            ->where('panel.navigation.1.items.0.label', 'Published posts')
            ->where('panel.navigation.1.items.1.label', 'Comments')
            ->where('panel.navigation.2.kind', 'link')
            ->where('panel.navigation.2.url', '/host')
            ->where('panel.navigation.3.label', 'Resources')
            ->where('panel.navigation.3.items.0.label', 'Posts')
            ->has('panel.switcher', 8)
            ->where('panel.switcher.2.url', null)
            ->where('panel.switcher.1.url', url('/dashboard-demo/dashboard')));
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
