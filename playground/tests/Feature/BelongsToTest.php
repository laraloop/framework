<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BelongsToTest extends TestCase
{
    use RefreshDatabase;

    public function test_comment_host_assigns_identity_and_saves_only_an_allowed_post(): void
    {
        $this->withoutVite();
        $editor = User::factory()->create();
        $foreign = User::factory()->create();
        $a = Post::factory()->create(['user_id' => $editor->id, 'title' => 'A', 'status' => 'published']);
        $b = Post::factory()->create(['user_id' => $editor->id, 'title' => 'B', 'status' => 'published']);
        $outside = Post::factory()->create(['user_id' => $foreign->id, 'status' => 'published']);
        $posts = Post::all()->toArray();
        $this->actingAs($editor);
        $this->post('/admin/comments', ['body' => 'Created', 'post' => (string) $a->id, 'user_id' => $foreign->id, 'slug' => 'forged', 'approved' => true])->assertRedirect();
        $comment = Comment::sole();
        $this->assertSame($editor->id, $comment->user_id);
        $this->assertNotSame('forged', $comment->slug);
        $this->assertFalse($comment->approved);
        $this->assertSame($a->id, $comment->post_id);
        $url = '/admin/comments/'.$comment->slug;
        $this->patch($url, ['body' => 'Updated', 'post' => (string) $b->id])->assertRedirect($url.'/edit');
        $this->assertSame($b->id, $comment->fresh()->post_id);
        $this->patch($url, ['body' => 'Attack', 'post' => (string) $outside->id])->assertSessionHasErrors('post', errorBag: 'laraloopResource');
        $this->assertSame('Updated', $comment->fresh()->body);
        $this->assertSame($posts, Post::all()->toArray());
        $this->actingAs($foreign)->patch($url, ['body' => 'Foreign'])->assertNotFound();
        $this->actingAs(User::factory()->create(['can_manage_posts' => false]))->getJson('/admin/comments/_fields/post/options?operation=create&q=A')->assertForbidden();
    }
}
