<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Note;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ResourceDetailDialogTest extends TestCase
{
    use RefreshDatabase;

    public function test_real_detail_example_reuses_structured_schema_and_local_entry_without_changing_other_resources(): void
    {
        $this->withoutVite();
        $editor = User::factory()->create();
        $this->actingAs($editor);
        $post = Post::factory()->create(['user_id' => $editor->id, 'title' => 'Dialog parent', 'status' => 'published']);
        $base = '/admin/detail-dialog-posts';
        $url = $base.'/Dialog%20parent';
        $this->get($base)->assertInertia(fn (Assert $page) => $page->where('table.rows.0.actions.0.behavior', ['presentation' => 'dialog', 'kind' => 'resource-detail', 'detailUrl' => $url]));
        $json = $this->getJson($url)->assertOk()->assertJsonPath('title', 'Detail dialog posts · #Dialog parent')->assertJsonPath('detail.schema.0.kind', 'grid')->assertJsonPath('detail.schema.0.schema.0.kind', 'section');
        $this->get($url)->assertInertia(fn (Assert $page) => $page->component('ResourceDetail', false)->where('detail', $json->json('detail'))->has('actions.header')->has('recordNavigation.items', 4));
        $this->assertStringContainsString('app:post-status', json_encode($json->json('detail')));
        $this->assertEqualsCanonicalizing(['title', 'detail'], array_keys($json->json()));
        $this->get('/admin/posts')->assertInertia(fn (Assert $page) => $page->where('table.rows.0.actions.0.behavior.kind', 'link'));
        $this->get('/admin/form-dialog-posts')->assertInertia(fn (Assert $page) => $page->where('actions.header.0.behavior.kind', 'resource-form'));

        $comment = Comment::forceCreate(['user_id' => $editor->id, 'post_id' => $post->id, 'slug' => 'dialog-comment', 'body' => 'Related detail', 'approved' => true, 'can_read' => true]);
        $related = $url.'/comments';
        $this->get($related)->assertInertia(fn (Assert $page) => $page->where('table.rows.0.actions.0.behavior', ['presentation' => 'dialog', 'kind' => 'resource-detail', 'detailUrl' => $related.'/'.$comment->slug]));
        $this->getJson($related.'/'.$comment->slug)->assertOk()->assertJsonPath('title', 'Comments · #dialog-comment')->assertJsonPath('detail.schema.0.content.text', 'Related detail');
        $note = Note::forceCreate(['user_id' => $editor->id, 'post_id' => $post->id, 'title' => 'Trashed detail']);
        $note->delete();
        $this->getJson($url.'/notes/'.$note->id)->assertOk()->assertJsonPath('detail.schema.0.content.text', 'Trashed detail');
        $filters = json_encode([['field' => 'trashed', 'operator' => 'is', 'value' => ['type' => 'enum', 'value' => 'trashed']]]);
        $this->get($url.'/notes?'.http_build_query(['filters' => $filters]))->assertInertia(fn (Assert $page) => $page->where('table.rows.0.actions.0.behavior', ['presentation' => 'dialog', 'kind' => 'resource-detail', 'detailUrl' => $url.'/notes/'.$note->id]));
    }
}
