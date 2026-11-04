<?php

namespace Tests\Feature;

use App\Laraloop\Panels\Demo\AdminPanel;
use App\Laraloop\Panels\Fixtures\BrowserPanel;
use App\Laraloop\Resources\Posts\ExtendedPostResource;
use App\Laraloop\Resources\Posts\PostResource;
use App\Models\Attachment;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Database\Seeders\RelationExamplesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Laraloop\Http\HandleInertiaRequests;
use Tests\TestCase;

class FormLayoutsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $request = Request::create('/admin/posts');
        $request->setRouteResolver(fn () => app('router')->getRoutes()->match($request));
        $this->withHeaders(['X-Inertia-Version' => (new HandleInertiaRequests)->version($request)]);
    }

    public function test_related_resources_are_registered_once_and_forms_save_all_tabs(): void
    {
        foreach ([new AdminPanel, new BrowserPanel] as $panel) {
            $keys = array_map(fn ($config) => $config->key(), $panel->resources());
            $this->assertCount(23, $keys);
            $this->assertCount(23, array_unique($keys));
        }
        $this->assertSame([], (new PostResource)->relations());
        $this->assertSame([], (new ExtendedPostResource)->relations());
        $this->actingAs(User::factory()->create());
        $this->get('/admin/related-posts/create', ['X-Inertia' => 'true'])->assertOk()
            ->assertJsonPath('props.form.schema.0.kind', 'tabs')->assertJsonMissingPath('props.form.fields')
            ->assertJsonPath('props.form.schema.0.schema.0.schema.0.schema.0.schema.0.kind', 'form-layout')
            ->assertJsonPath('props.form.schema.0.schema.0.schema.0.schema.0.schema.0.schema.0.props.description', 'The public title of this post.')
            ->assertJsonPath('props.form.schema.0.schema.0.schema.0.schema.0.schema.0.schema.0.props.labelTooltip', 'Changing the title also changes the record URL.')
            ->assertJsonPath('props.form.schema.0.schema.1.schema.0.align', 'stretch')
            ->assertJsonPath('props.form.schema.0.schema.1.schema.0.schema.0.schema.0.align', 'end');
        $this->get('/admin/extended-posts/create', ['X-Inertia' => 'true'])->assertOk()
            ->assertJsonPath('props.form.schema.0.props.description', 'A local extension using the same field contract.');
        $this->post('/admin/related-posts', ['title' => '', 'status' => 'invalid'])
            ->assertSessionHasErrors(['title', 'status'], errorBag: 'laraloopResource');
        $this->assertSame(0, Post::count());
        $this->post('/admin/related-posts', ['title' => 'Structured', 'status' => 'published', 'published_on' => '2026-10-27', 'is_featured' => true])
            ->assertRedirect('/admin/related-posts/Structured/edit');
        $record = Post::sole();
        $this->patch('/admin/related-posts/Structured', ['title' => 'Renamed', 'status' => 'draft', 'published_on' => null, 'is_featured' => false, 'user_id' => 99])
            ->assertRedirect('/admin/related-posts/Renamed/edit');
        $record->refresh();
        $this->assertSame('Renamed', $record->title);
        $this->assertSame(auth()->id(), $record->user_id);
        $this->assertFalse($record->is_featured);
        $this->assertNull($record->published_on);
    }

    public function test_derived_forms_and_details_declare_their_own_header_actions(): void
    {
        $this->actingAs($user = User::factory()->create());
        $post = Post::factory()->create(['user_id' => $user->id, 'title' => 'Draft example', 'status' => 'draft']);
        foreach (['posts', 'extended-posts', 'related-posts', 'form-sections', 'form-grid', 'form-mixed'] as $slug) {
            $key = $slug === 'related-posts' ? rawurlencode($post->title) : $post->id;
            $response = $this->get('/admin/'.$slug.'/'.$key.'/edit', ['X-Inertia' => 'true'])->assertOk();
            $primary = array_values(array_filter($response->json('props.actions.header'), fn ($action) => $action['primary']));
            $this->assertSame(['publish'], array_column($primary, 'key'));
            $this->get('/admin/'.$slug.'/create', ['X-Inertia' => 'true'])->assertJsonCount(0, 'props.actions.header');
            $detail = $this->get('/admin/'.$slug.'/'.$key, ['X-Inertia' => 'true'])->assertOk();
            $this->assertSame(['publish'], array_column(array_filter($detail->json('props.actions.header'), fn ($action) => $action['primary']), 'key'));
        }
    }

    public function test_additive_seeder_preserves_existing_and_modified_data_when_repeated(): void
    {
        $editor = User::factory()->create(['email' => 'editor@example.test']);
        User::factory()->create(['email' => 'reader@example.test']);
        $foreign = Post::factory()->create(['user_id' => $editor->id, 'title' => 'Manual record']);
        $before = $foreign->fresh()->getAttributes();
        $this->seed(RelationExamplesSeeder::class);
        $parent = Post::findOrFail(Comment::where('slug', 'comment-01')->value('post_id'));
        $parent->update(['title' => 'Human renamed the example', 'status' => 'published']);
        $comment = Comment::where('slug', 'comment-01')->sole();
        $comment->update(['body' => 'Human text', 'approved' => false]);
        $attachment = Attachment::firstOrFail();
        $attachment->update(['media_type' => 'custom/type']);
        $this->seed(RelationExamplesSeeder::class);
        $this->assertSame([3, 33, 2, 2], [Post::count(), Comment::count(), Attachment::count(), User::count()]);
        $this->assertSame($before, $foreign->fresh()->getAttributes());
        $this->assertSame('Human renamed the example', $parent->fresh()->title);
        $this->assertSame('published', $parent->fresh()->status);
        $this->assertSame('Human text', $comment->fresh()->body);
        $this->assertFalse($comment->fresh()->approved);
        $this->assertSame('custom/type', $attachment->fresh()->media_type);
    }

    public function test_additive_seeder_requires_existing_editor_without_creating_users(): void
    {
        try {
            $this->seed(RelationExamplesSeeder::class);
            $this->fail('Expected the missing editor to stop preparation.');
        } catch (\RuntimeException $error) {
            $this->assertStringContainsString('existing editor', $error->getMessage());
        }
        $this->assertSame([0, 0, 0, 0], [User::count(), Post::count(), Comment::count(), Attachment::count()]);
    }
}
