<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Middleware\HandleHostInertiaRequests;
use App\Models\Post;
use App\Models\User;
use App\Support\BrowserEnvironment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
use Laraloop\Http\HandleInertiaRequests;
use Tests\TestCase;

class FoundationTest extends TestCase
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

    public function test_real_login_intended_location_and_logout(): void
    {
        $user = User::factory()->create(['email' => 'editor@example.test']);
        $this->get('/admin/posts')->assertRedirect('/login');
        $this->post('/login', ['email' => $user->email, 'password' => 'incorrect'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/admin/posts');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_guest_inertia_navigation_opens_login_document_and_keeps_intended(): void
    {
        $user = User::factory()->create();
        $this->get('/admin/posts/create', ['X-Inertia' => 'true'])
            ->assertRedirect('/login')
            ->assertSessionHas('url.intended', url('/admin/posts/create'));
        $this->get('/login', ['X-Inertia' => 'true'])
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', url('/login'))
            ->assertSessionHas('url.intended', url('/admin/posts/create'));
        $this->get('/login')->assertOk()->assertViewIs('login');
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/admin/posts/create');
        $this->assertAuthenticatedAs($user);
    }

    public function test_guest_write_is_not_replayed_after_login(): void
    {
        $user = User::factory()->create();
        $this->from('/admin/posts/create')->post('/admin/posts', ['title' => 'Do not replay'], ['X-Inertia' => 'true'])
            ->assertRedirect('/login')
            ->assertSessionHas('url.intended', url('/admin/posts/create'));
        $this->get('/login', ['X-Inertia' => 'true'])->assertStatus(409);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/admin/posts/create');
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_store_assigns_owner_ignores_foreign_attributes_and_saves_once(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $saved = 0;
        Post::saved(function () use (&$saved) {
            $saved++;
        });
        $this->from('/admin/posts/create')->post('/admin/posts', ['title' => '  New title  ', 'status' => 'published', 'published_on' => '2026-10-22', 'is_featured' => true, 'user_id' => 999, 'can_manage_posts' => false])->assertRedirect('/admin/posts/1/edit');
        $post = Post::firstOrFail();
        $this->assertSame($user->id, $post->user_id);
        $this->assertSame('New title', $post->title);
        $this->assertTrue($post->is_featured);
        $this->assertSame('2026-10-22', $post->published_on->format('Y-m-d'));
        $this->assertSame(1, $saved);
        $this->from('/admin/posts/1/edit')->patch('/admin/posts/1', ['title' => '', 'status' => 'draft', 'published_on' => '2026-02-31', 'is_featured' => 'no'])->assertSessionHasErrors(['title', 'published_on', 'is_featured'], errorBag: 'laraloopResource');
        $this->assertSame(1, $saved);
        $this->patch('/admin/posts/1', ['title' => 'Updated', 'status' => 'draft', 'published_on' => '', 'is_featured' => false])->assertRedirect('/admin/posts/1/edit');
        $post->refresh();
        $this->assertFalse($post->is_featured);
        $this->assertNull($post->published_on);
        $this->assertSame(2, $saved);
    }

    public function test_created_record_redirects_to_index_when_update_is_denied(): void
    {
        $this->actingAs(User::factory()->create());
        Gate::before(fn ($user, $ability) => $ability === 'update' ? false : null);
        $this->post('/admin/posts', ['title' => 'Create only', 'status' => 'draft', 'is_featured' => false])->assertRedirect('/admin/posts');
    }

    public function test_session_flags_apply_and_host_inertia_props_are_separate(): void
    {
        $user = User::factory()->create(['can_access_panel' => false]);
        $this->actingAs($user);
        $this->get('/admin/posts')->assertForbidden();
        $user->can_access_panel = true;
        $user->can_view_posts = false;
        $user->save();
        $this->get('/admin/posts')->assertForbidden();
        $user->can_view_posts = true;
        $user->save();
        $this->get('/admin/posts', ['X-Inertia' => 'true'])->assertJsonPath('component', 'ResourceIndex')->assertJsonMissingPath('props.hostMarker');
    }

    public function test_host_inertia_route_is_independent(): void
    {
        $this->get('/host', ['X-Inertia' => 'true', 'X-Inertia-Version' => (new HandleHostInertiaRequests)->version(request()) ?? ''])->assertJsonPath('component', 'Host')->assertJsonPath('props.hostMarker', 'Playground host')->assertJsonMissingPath('props.panel');
    }

    public function test_extension_payload_and_public_entry_are_used(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/admin/extended-posts/create', ['X-Inertia' => 'true'])->assertJsonPath('props.form.schema.0.type', 'playground:paragraph-title');
        $this->post('/admin/extended-posts', ['title' => 'Local extension', 'status' => 'draft'])->assertRedirect('/admin/extended-posts/1/edit');
    }

    public function test_root_view_reads_configured_vite_entry_and_host_keeps_its_own(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/admin/posts')->assertViewIs('laraloop::app');
        $this->get('/host')->assertViewIs('host');
        config(['laraloop.vite_entry' => 'resources/js/custom-admin.tsx']);
        Vite::shouldReceive('isRunningHot')->andReturn(false);
        Vite::shouldReceive('reactRefresh')->once()->andReturn('');
        Vite::shouldReceive('__invoke')->with('resources/js/custom-admin.tsx')->once()->andReturn('<script data-custom-entry></script>');
        $this->get('/admin/posts')->assertSee('data-custom-entry', false);
    }

    public function test_reset_guard_refuses_the_phpunit_database_and_diagnostics_are_unavailable(): void
    {
        $this->get('/_browser/environment')->assertNotFound();
        $this->expectException(\RuntimeException::class);
        BrowserEnvironment::assertIsolated();
    }
}
