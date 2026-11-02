<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardWidgetsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_panels_use_host_scope_extension_and_locale(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $other = User::factory()->create();
        Post::factory()->create(['user_id' => $user->id, 'status' => 'published', 'quantity' => 44, 'rating' => 3, 'created_at' => now()->subDays(2)]);
        Post::factory()->create(['user_id' => $other->id, 'quantity' => 999, 'created_at' => now()->subDays(2)]);
        $this->actingAs($user)->getJson('/dashboard-demo/dashboard/widgets/quantity-goal')->assertOk()->assertJsonPath('data.value', 44)->assertJsonPath('periods.selected', 30);
        $this->getJson('/dashboard-it/dashboard/widgets/my-posts')->assertOk()->assertJsonPath('label', 'I miei post')->assertJsonPath('data.value', 1);
        $this->getJson('/dashboard-demo/dashboard/widgets/summary')->assertOk()->assertJsonPath('type', 'app:publishing-summary')->assertJsonPath('data.items.0.text', '1');
        $this->getJson('/dashboard-demo/dashboard/widgets/status-bar')->assertOk()->assertJsonPath('data.total', 1)->assertJsonPath('data.groups.0.label', 'Published');
        $this->getJson('/dashboard-demo/dashboard/widgets/quantity-by-status')->assertOk()->assertJsonPath('data.series.0.points.0.value', 44);
        $this->getJson('/dashboard-demo/dashboard/widgets/top-posts')->assertOk()->assertJsonCount(1, 'data.rows')->assertJsonPath('data.columns.1.type', 'app:post-status-column')->assertJsonPath('data.rows.0.cells.status.text', 'Published');
        $this->getJson('/dashboard-it/dashboard/widgets/status-bar')->assertNotFound();
        $this->get('/dashboard-demo/dashboard')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('panel.navigation.1.label', 'Resources')
                ->where('panel.navigation.1.items.0.label', 'Posts'));
        $user->can_manage_posts = false;
        $this->getJson('/dashboard-demo/dashboard/widgets/summary')->assertForbidden();
        $this->get('/dashboard-demo/dashboard')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('panel.icon', null)
                ->where('panel.navigation.0.label', 'Dashboard')
                ->has('panel.navigation', 2)
                ->has('panel.switcher', 8)
                ->where('panel.switcher.1.url', null)
                ->where('panel.switcher.2.url', url('/search-demo/dashboard')));
    }
}
