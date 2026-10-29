<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Tests\TestCase;

class BelongsToTest extends TestCase
{
    use RefreshDatabase;

    public function test_comment_host_assigns_identity_and_saves_only_an_allowed_post(): void
    {
        $this->withoutVite();
        Log::spy();
        $editor = User::factory()->create();
        $foreign = User::factory()->create();
        $a = Post::factory()->create(['user_id' => $editor->id, 'title' => 'A', 'status' => 'published']);
        $b = Post::factory()->create(['user_id' => $editor->id, 'title' => 'B', 'status' => 'published']);
        $outside = Post::factory()->create(['user_id' => $foreign->id, 'status' => 'published']);
        $posts = Post::all()->toArray();
        $this->actingAs($editor);
        $this->post('/admin/comments', ['body' => 'Created', 'post' => (string) $a->id, 'user_id' => $foreign->id, 'slug' => 'forged', 'approved' => true])->assertRedirect();
        $comment = Comment::sole();
        Log::shouldHaveReceived('info')->with('Comment saved from Laraloop', ['comment_id' => $comment->id, 'operation' => 'create'])->once();
        $this->assertSame($editor->id, $comment->user_id);
        $this->assertTrue(Str::isUuid($comment->slug));
        $this->assertFalse($comment->approved);
        $this->assertSame($a->id, $comment->post_id);
        $url = '/admin/comments/'.$comment->slug;
        $this->patch($url, ['body' => 'Updated', 'post' => (string) $b->id, 'user_id' => $foreign->id, 'slug' => 'forged'])->assertRedirect($url.'/edit');
        $this->assertSame($b->id, $comment->fresh()->post_id);
        $this->assertSame($editor->id, $comment->fresh()->user_id);
        $this->assertSame($comment->slug, $comment->fresh()->slug);
        $this->patch($url, ['body' => 'Attack', 'post' => (string) $outside->id])->assertSessionHasErrors('post', errorBag: 'laraloopResource');
        $this->assertSame('Updated', $comment->fresh()->body);
        Log::shouldHaveReceived('info')->with('Comment saved from Laraloop', ['comment_id' => $comment->id, 'operation' => 'edit'])->once();
        Log::shouldHaveReceived('info')->twice();
        $this->assertSame($posts, Post::all()->toArray());
        $this->actingAs($foreign)->patch($url, ['body' => 'Foreign'])->assertNotFound();
        $this->actingAs(User::factory()->create(['can_manage_posts' => false]))->getJson('/admin/comments/_fields/post/options?operation=create&q=A')->assertForbidden();
    }
}
