<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BelongsToManyRelationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_related_attach_and_detach_preserve_shared_targets(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $this->actingAs($user);
        $post = Post::factory()->create(['user_id' => $user->id]);
        $other = Post::factory()->create(['user_id' => $user->id]);
        foreach (range(1, 24) as $i) {
            Tag::create(['user_id' => $user->id, 'name' => sprintf('Catalog tag %02d', $i)]);
        }
        $post->tags()->attach([1, 2]);
        $other->tags()->attach([1, 3]);
        $url = '/admin/relation-posts/'.$post->id.'/tags';
        $input = ['target' => ['kind' => 'standalone'], 'origin' => ['page' => 'index', 'query' => ['filters' => '[]', 'page' => 1]]];
        $candidates = $this->getJson($url.'/_actions/attach/candidates?'.http_build_query($input))->assertOk()->assertJsonPath('table.pagination.total', 22);
        $key = $candidates->json('table.rows.0.key');
        $this->post($url.'/_actions/attach', [...$input, 'data' => ['recordKeys' => [$key]]])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(3, $post->tags()->count());
        $tag = $post->tags()->orderBy('name')->firstOrFail();
        $this->post($url.'/_actions/detach', [...$input, 'target' => ['kind' => 'record', 'recordKey' => (string) $tag->id], 'data' => []])->assertSessionHasNoErrors();
        $this->assertSame(2, $post->tags()->count());
        $this->assertTrue($other->tags()->whereKey($tag->id)->exists());
        $this->assertSame(24, Tag::count());
    }
}
