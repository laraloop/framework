<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Pagination\Cursor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Laraloop\Notifications\Notification;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Tests\DatabaseNotificationsTestCase;
use Laraloop\Tests\Fixtures\AuthenticationUser;
use Laraloop\Tests\Fixtures\EnforceCsrf;
use Laraloop\Tests\Fixtures\NotificationsPanel;
use Laraloop\Tests\Fixtures\OtherNotificationsPanel;
use Laraloop\Tests\Fixtures\PostResource;
use Laraloop\Tests\Fixtures\TestPanel;

class DatabaseNotificationsTest extends DatabaseNotificationsTestCase
{
    public function test_personal_scope_is_shared_by_every_operation_and_uses_panel_guard(): void
    {
        $user = $this->member();
        $other = AuthenticationUser::create(['email' => 'other@example.test', 'password' => 'irrelevant']);
        Notification::make('Mine')->database($user, NotificationsPanel::class);
        Notification::make('Other Panel')->database($user, OtherNotificationsPanel::class);
        Notification::make('Other user')->database($other, NotificationsPanel::class);
        $host = $user->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'host', 'data' => ['message' => 'Host']]);
        $mine = $user->notifications()->where('data->message', 'Mine')->firstOrFail();
        $foreign = [$other->notifications()->first()->id, $user->notifications()->where('data->message', 'Other Panel')->first()->id, $host->id, (string) Str::uuid()];
        $this->actingAs($other, 'web')->actingAs($user, 'panel');
        $this->getJson('/inbox/notifications')->assertOk()->assertJsonCount(1, 'items')->assertJsonPath('items.0.message', 'Mine')->assertJsonPath('unreadCount', 1)->assertJsonMissingPath('items.0.notifiable_id');
        $this->getJson('/inbox/notifications/unread-count')->assertJsonPath('unreadCount', 1);
        foreach ($foreign as $id) {
            $this->patchJson('/inbox/notifications/'.$id, ['read' => true])->assertNotFound();
            $this->deleteJson('/inbox/notifications/'.$id)->assertNotFound();
        }
        foreach ([true, true, false, false] as $read) {
            $this->patchJson('/inbox/notifications/'.$mine->id, ['read' => $read, 'panel' => 'other', 'recipient' => $other->id])->assertNoContent();
            $this->assertSame($read, $mine->fresh()->read_at !== null);
        }
        $this->postJson('/inbox/notifications/read-all')->assertNoContent();
        $this->assertSame(3, DB::table('notifications')->whereNull('read_at')->count());
        $this->deleteJson('/inbox/notifications/'.$mine->id)->assertNoContent();
        $this->getJson('/inbox/notifications/unread-count')->assertJsonPath('unreadCount', 0);
        $this->assertSame(3, DB::table('notifications')->count());
    }

    public function test_cursor_order_unread_filter_and_read_all_include_the_whole_scope(): void
    {
        $user = $this->member();
        for ($i = 1; $i <= 27; $i++) {
            $user->notifications()->create(['id' => sprintf('00000000-0000-0000-0000-%012d', $i), 'type' => 'test', 'data' => Notification::make('Item '.$i)->toDatabase(NotificationsPanel::class), 'created_at' => '2026-11-01 10:00:00', 'read_at' => $i > 20 ? now() : null]);
        }
        $this->actingAs($user, 'panel');
        $first = $this->getJson('/inbox/notifications')->assertJsonCount(20, 'items')->assertJsonPath('items.0.message', 'Item 27')->assertJsonPath('unreadCount', 20);
        $next = $this->getJson('/inbox/notifications?'.http_build_query(['cursor' => $first->json('nextCursor')]))->assertJsonCount(7, 'items')->assertJsonPath('items.0.message', 'Item 7')->assertJsonPath('nextCursor', null);
        $this->assertCount(27, array_unique([...array_column($first->json('items'), 'id'), ...array_column($next->json('items'), 'id')]));
        $this->getJson('/inbox/notifications?filter=unread')->assertJsonCount(20, 'items')->assertJsonPath('items.0.message', 'Item 20')->assertJsonPath('nextCursor', null);
        $this->postJson('/inbox/notifications/read-all')->assertNoContent();
        $this->getJson('/inbox/notifications?filter=unread')->assertJsonCount(0, 'items')->assertJsonPath('unreadCount', 0);
    }

    public function test_invalid_inputs_cannot_be_interpreted_as_another_command_or_page(): void
    {
        $user = $this->member();
        Notification::make('Mine')->database($user, NotificationsPanel::class);
        $id = $user->notifications()->first()->id;
        $this->actingAs($user, 'panel');
        foreach ([[], ['read' => null], ['read' => 'false'], ['read' => 1], ['read' => 0], ['read' => []]] as $input) {
            $this->patchJson('/inbox/notifications/'.$id, $input)->assertUnprocessable()->assertJsonValidationErrors('read');
        }
        foreach (['filter=wrong', 'filter=', 'filter[]=all', 'cursor=garbage', 'cursor=', 'cursor[]=abc', 'cursor='.(new Cursor(['id' => $id]))->encode()] as $query) {
            $this->getJson('/inbox/notifications?'.$query)->assertUnprocessable();
        }
        $this->assertNull($user->notifications()->first()->read_at);
    }

    public function test_access_is_checked_before_notifications_queries_and_disabled_panels_do_not_query(): void
    {
        DB::enableQueryLog();
        foreach ([['GET', ''], ['GET', '/unread-count'], ['POST', '/read-all'], ['PATCH', '/missing'], ['DELETE', '/missing']] as [$method, $path]) {
            $this->json($method, '/inbox/notifications'.$path, ['read' => true])->assertUnauthorized();
        }
        $user = $this->member();
        Gate::define('accessLaraloopPanel', fn () => false);
        $this->actingAs($user, 'panel');
        foreach ([['GET', ''], ['GET', '/unread-count'], ['POST', '/read-all'], ['PATCH', '/missing'], ['DELETE', '/missing']] as [$method, $path]) {
            $this->json($method, '/inbox/notifications'.$path, ['read' => true])->assertForbidden();
        }
        $this->assertEmpty(array_filter(DB::getQueryLog(), fn ($q) => str_contains($q['query'], 'notifications')));
        Gate::define('accessLaraloopPanel', fn () => true);
        $this->page('/inbox/posts')->assertJsonPath('props.panel.notifications.listUrl', '/inbox/notifications');
        $this->page('/auth/posts')->assertJsonPath('props.panel.notifications', null);
        $this->getJson('/auth/notifications')->assertNotFound();
        $this->assertEmpty(array_filter(DB::getQueryLog(), fn ($q) => str_contains($q['query'], 'notifications')));
    }

    public function test_notification_writes_use_the_existing_csrf_boundary(): void
    {
        $this->app->bind(PreventRequestForgery::class, EnforceCsrf::class);
        $user = $this->member();
        Notification::make('Mine')->database($user, NotificationsPanel::class);
        $id = $user->notifications()->firstOrFail()->id;
        $this->actingAs($user, 'panel')->get('/inbox/posts')->assertOk();
        $this->patchJson('/inbox/notifications/'.$id, ['read' => true])->assertStatus(419);
        $this->deleteJson('/inbox/notifications/'.$id)->assertStatus(419);
        $this->postJson('/inbox/notifications/read-all')->assertStatus(419);
        $this->patchJson('/inbox/notifications/'.$id, ['read' => true, '_token' => session()->token()])->assertNoContent();
    }

    public function test_notifications_segment_is_reserved_only_with_opt_in(): void
    {
        $plain = new class extends TestPanel
        {
            public function resources(): array
            {
                return [PostResource::make()->routeSlug('notifications')];
            }
        };
        (new PanelRegistry)->register($plain);
        $enabled = new class extends NotificationsPanel
        {
            public function resources(): array
            {
                return [PostResource::make()->routeSlug('notifications')];
            }
        };
        $this->expectException(\InvalidArgumentException::class);
        (new PanelRegistry)->register($enabled);
    }
}
