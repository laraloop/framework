<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Note;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HasManyAssociationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_comments_reassign_without_nullable_fk_and_notes_associate_then_dissociate(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $this->actingAs($user);
        $a = Post::factory()->create(['user_id' => $user->id]);
        $b = Post::factory()->create(['user_id' => $user->id]);
        $comment = Comment::create(['post_id' => $b->id, 'user_id' => $user->id, 'body' => 'Transfer', 'approved' => true]);
        $free = Note::forceCreate(['user_id' => $user->id, 'title' => 'Free']);
        $other = Note::forceCreate(['user_id' => $user->id, 'title' => 'Other', 'post_id' => $b->id]);
        $base = '/admin/relation-posts/'.$a->id;
        $input = ['target' => ['kind' => 'standalone'], 'origin' => ['page' => 'index', 'query' => ['filters' => '[]', 'page' => 1]]];
        // Moderation indexQuery excludes approved comments; the Associate catalog must not.
        $this->getJson($base.'/comments/_actions/associate/candidates?'.http_build_query($input))->assertOk()->assertJsonPath('table.rows.0.key', $comment->slug);
        $this->post($base.'/comments/_actions/associate', [...$input, 'data' => ['recordKeys' => [$comment->slug]]])->assertSessionHasNoErrors();
        $this->assertSame($a->id, $comment->fresh()->post_id);
        $this->post($base.'/comments/_actions/dissociate', [...$input, 'target' => ['kind' => 'record', 'recordKey' => $comment->slug]])->assertNotFound();
        $this->getJson($base.'/notes/_actions/associate-free/candidates?'.http_build_query($input))->assertJsonPath('table.pagination.total', 1);
        $this->post($base.'/notes/_actions/associate', [...$input, 'data' => ['recordKeys' => [(string) $free->id, (string) $other->id]]])->assertSessionHasNoErrors();
        $this->assertSame([$a->id, $a->id], Note::orderBy('id')->pluck('post_id')->all());
        $this->post($base.'/notes/_actions/dissociate', [...$input, 'target' => ['kind' => 'bulk', 'selection' => ['mode' => 'all', 'excluded' => [(string) $other->id]]]])->assertSessionHasNoErrors();
        $this->assertNull($free->fresh()->post_id);
        $this->assertSame($a->id, $other->fresh()->post_id);
        $this->assertSame(2, Note::count());
        $this->assertSame(1, Comment::count());
        // The host's mandatory Comment FK remains unchanged.
        $this->expectException(QueryException::class);
        $comment->forceFill(['post_id' => null])->save();
    }
}
