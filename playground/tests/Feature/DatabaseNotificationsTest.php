<?php

namespace Tests\Feature;

use App\Laraloop\Panels\Demo\NotificationsPanel;
use App\Models\Post;
use App\Models\User;
use App\Notifications\PostPublished;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Laraloop\Notifications\Notification;
use Tests\TestCase;

class DatabaseNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_reuses_host_schema_dashboard_account_and_native_notifications(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $other = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $user->id]);
        $user->notify(new PostPublished('/notifications-demo/posts/'.$post->id));
        Notification::make('Other user')->database($other, NotificationsPanel::class);
        $this->actingAs($user)->get('/notifications-demo/dashboard')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('panel.notifications.listUrl', '/notifications-demo/notifications')
            ->where('panel.account.url', '/notifications-demo/account')
            ->where('panel.logout.url', url('/notifications-demo/logout')));
        $this->getJson('/notifications-demo/notifications')->assertOk()->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.message', 'Your post is published')->assertJsonPath('unreadCount', 1);
        $this->get('/notifications-demo/posts/'.$post->id)->assertOk();
        $this->postJson('/notifications-demo/notifications/read-all')->assertNoContent();
        $this->assertNull($other->notifications()->firstOrFail()->read_at);
    }
}
