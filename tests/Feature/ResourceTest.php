<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Auth\Access\Gate as LaravelGate;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Laraloop\Tests\Fixtures\Post;
use Laraloop\Tests\Fixtures\PostPolicy;
use Laraloop\Tests\Fixtures\PostResource;
use Laraloop\Tests\Fixtures\RelatedParent;
use Laraloop\Tests\Fixtures\RoutePost;
use Laraloop\Tests\Fixtures\User;
use Laraloop\Tests\TestCase;

class MissingMethodsPolicy {}
class NullViewAnyPolicy
{
    public function viewAny(User $user): ?bool
    {
        return null;
    }
}
class ResourceTest extends TestCase
{
    public function test_record_titles_are_explicit_and_keep_zero_primary_key_and_localized_fallback(): void
    {
        $record = $this->record(['title' => 'Human title']);
        $resource = new PostResource;
        $this->assertSame('Posts #'.$record->getKey(), $resource->recordTitle($record));
        app()->setLocale('it');
        $this->assertSame('Articoli #'.$record->getKey(), $resource->recordTitle($record));
        $configured = new class extends PostResource
        {
            protected static ?string $titleAttribute = 'title';

            public function singularLabel(): string
            {
                return 'Articolo';
            }
        };
        foreach ([null, '', 0, '0', 'Named'] as $value) {
            $record->title = $value;
            $this->assertSame($value === null || $value === '' ? 'Articolo #'.$record->getKey() : (string) $value, $configured->recordTitle($record));
        }
        $slug = new RelatedParent;
        $slug->id = 27;
        $slug->title = 'route-slug';
        $this->assertSame('Articoli #27', $resource->recordTitle($slug));
        $composed = new class extends PostResource
        {
            public function recordTitle(Model $record): string
            {
                return 'Prefix '.$record->title;
            }
        };
        $this->assertSame('Prefix route-slug', $composed->recordTitle($slug));
    }

    public function test_common_page_data_resolves_icons_labels_and_authorized_navigation_per_request(): void
    {
        $this->actingAs($this->user());
        $post = $this->record();
        foreach (['/admin/posts', '/admin/posts/'.$post->id, '/admin/posts/'.$post->id.'/edit', '/admin/posts/create'] as $url) {
            $props = $this->page($url)->assertOk()->json('props');
            $navigation = collect($props['panel']['navigation'][0]['items']);
            $this->assertNull($navigation->firstWhere('url', '/admin/posts')['icon']);
            $this->assertSame('app:posts', $navigation->firstWhere('url', '/admin/query')['icon']);
            $this->assertSame('Posts', $props['resource']['label']);
            $this->assertSame('View options', $props['localization']['messages']['@laraloop.table.view_options']);
        }
        Gate::before(fn ($user, $ability, $arguments) => $ability === 'viewAny' && $arguments[0] === RoutePost::class ? false : null);
        $italian = $this->withHeader('X-Locale', 'it')->page('/admin/posts')->assertOk();
        $italian->assertJsonPath('props.panel.label', 'Amministrazione')->assertJsonPath('props.resource.label', 'Articoli');
        $this->assertNotContains('/admin/route-actions', array_column($italian->json('props.panel.navigation.0.items'), 'url'));
        $this->withHeader('X-Locale', 'en')->page('/admin/posts')->assertJsonPath('props.resource.label', 'Posts');
    }

    public function test_common_scope_index_scope_stable_pagination_and_direct_detail(): void
    {
        $this->actingAs($this->user());
        $draft = $this->record();
        for ($i = 0; $i < 29; $i++) {
            $this->record(['title' => 'Post '.$i, 'status' => 'published']);
        }
        $foreign = $this->record(['user_id' => 2, 'title' => 'Other owner']);
        $this->page('/admin/posts')->assertOk()->assertJsonCount(25, 'props.table.rows')->assertJsonPath('props.table.pagination.total', 30)->assertJsonPath('props.table.rows.0.key', (string) $draft->id);
        $this->page('/admin/posts?page=2')->assertJsonCount(5, 'props.table.rows');
        $this->page('/admin/published')->assertJsonPath('props.table.pagination.total', 29);
        $this->page('/admin/published/'.$draft->id)->assertOk()->assertJsonPath('props.detail.schema.0.content.text', 'First post');
        $this->page('/admin/posts/'.$foreign->id)->assertNotFound();
        $this->page('/admin/posts/'.$foreign->id.'/edit')->assertNotFound();
        $this->patch('/admin/posts/'.$foreign->id, ['title' => 'Attack'])->assertNotFound();
        $this->assertSame('Other owner', $foreign->fresh()->title);
    }

    public function test_validation_is_atomic_and_only_applicable_fields_are_applied(): void
    {
        $this->actingAs($this->user());
        $post = $this->record(['is_featured' => true, 'published_on' => '2026-10-22', 'creation_note' => 'Keep']);
        $this->from('/admin/posts/'.$post->id.'/edit')->patch('/admin/posts/'.$post->id, ['title' => 'Changed', 'status' => 'invalid', 'is_featured' => false, 'published_on' => null])->assertSessionHasErrors('status', errorBag: 'laraloopResource');
        $this->assertSame('First post', $post->fresh()->title);
        $this->assertTrue($post->fresh()->is_featured);
        $this->patch('/admin/posts/'.$post->id, ['title' => 'Saved', 'status' => 'draft', 'is_featured' => false, 'published_on' => null, 'user_id' => 99, 'id' => 800, 'creation_note' => 'Overwrite'])->assertRedirect('/admin/posts/'.$post->id.'/edit');
        $post->refresh();
        $this->assertSame('Saved', $post->title);
        $this->assertFalse($post->is_featured);
        $this->assertNull($post->published_on);
        $this->assertSame(1, $post->user_id);
        $this->assertSame('Keep', $post->creation_note);
        $this->page('/admin/posts/'.$post->id.'/edit')->assertJsonCount(4, 'props.form.schema');
    }

    public function test_replacement_form_does_not_merge_or_clear_common_fields(): void
    {
        $this->actingAs($this->user());
        $post = $this->record(['status' => 'published']);
        $this->page('/admin/replacement/'.$post->id.'/edit')->assertJsonCount(1, 'props.form.schema')->assertJsonPath('props.form.schema.0.schema.0.kind', 'form-layout');
        $this->patch('/admin/replacement/'.$post->id, ['title' => 'Replacement', 'status' => 'draft'])->assertRedirect();
        $this->assertSame('published', $post->fresh()->status);
    }

    public function test_denials_cover_every_endpoint_and_read_does_not_grant_write(): void
    {
        $post = $this->record();
        foreach ([['panel' => false], ['view_posts' => false]] as $flags) {
            $this->actingAs($this->user($flags));
            foreach (['/admin/posts', '/admin/posts/create', '/admin/posts/'.$post->id, '/admin/posts/'.$post->id.'/edit'] as $url) {
                $this->page($url)->assertForbidden();
            }
            $this->post('/admin/posts', ['title' => 'Attack'])->assertForbidden();
            $this->patch('/admin/posts/'.$post->id, ['title' => 'Attack'])->assertForbidden();
        }
        $this->actingAs($this->user(['manage_posts' => false]));
        $this->page('/admin/posts/'.$post->id)->assertOk()->assertJsonCount(0, 'props.actions.header');
        $this->page('/admin/posts/create')->assertForbidden();
        $this->page('/admin/posts/'.$post->id.'/edit')->assertForbidden();
        $this->post('/admin/posts', ['title' => 'Attack'])->assertForbidden();
        $this->patch('/admin/posts/'.$post->id, ['title' => 'Attack'])->assertForbidden();
        $this->actingAs($this->user(['read_posts' => false]));
        $this->page('/admin/posts/'.$post->id)->assertForbidden();
        $this->assertSame(1, Post::count());
        $this->assertSame('First post', $post->fresh()->title);
    }

    public function test_missing_panel_ability_denies_an_authenticated_user_with_resource_policy(): void
    {
        $this->actingAs($this->user());
        Gate::swap(new LaravelGate(app(), fn () => auth()->user()));
        Gate::policy(Post::class, PostPolicy::class);
        $this->page('/admin/posts')->assertForbidden();
    }

    public function test_missing_policy_denies_even_with_gate_before_allow(): void
    {
        $this->actingAs($this->user());
        $gate = new LaravelGate(app(), fn () => auth()->user());
        Gate::swap($gate);
        Gate::before(fn () => true);
        $this->page('/admin/posts')->assertForbidden();
    }

    public function test_missing_methods_use_only_foundation_defaults_and_keep_gate_decisions(): void
    {
        $this->actingAs($this->user());
        $post = $this->record();
        Gate::policy(Post::class, MissingMethodsPolicy::class);
        $this->page('/admin/posts')->assertOk()->assertJsonCount(0, 'props.actions.header');
        $this->page('/admin/posts/'.$post->id)->assertForbidden();
        $this->page('/admin/posts/create')->assertForbidden();
        Gate::before(fn ($user, $ability) => $ability === 'viewAny' ? false : null);
        $this->page('/admin/posts')->assertForbidden();
    }

    public function test_explicit_method_returning_null_is_not_a_missing_method(): void
    {
        $this->actingAs($this->user());
        Gate::policy(Post::class, NullViewAnyPolicy::class);
        $this->page('/admin/posts')->assertForbidden();
    }

    public function test_gate_response_and_hooks_are_preserved(): void
    {
        $this->actingAs($this->user());
        Gate::policy(Post::class, MissingMethodsPolicy::class);
        Gate::after(fn ($user, $ability, $result) => $ability === 'viewAny' ? Response::deny('No') : null);
        $this->page('/admin/posts')->assertForbidden();
    }
}
