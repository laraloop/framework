<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Notifications\ChannelManager;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Laraloop\Operations\Operation;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Tests\Fixtures\ActionResource;
use Laraloop\Tests\Fixtures\AuthenticationUser;
use Laraloop\Tests\QueuedActionsTestCase;

class OperationNotificationsTest extends QueuedActionsTestCase
{
    public function test_native_delivery_is_independent_idempotent_and_preserves_read_state(): void
    {
        $calls = 0;
        ActionResource::$rows = [$this->command()->action(function () use (&$calls) {
            $calls++;
        })];
        $job = $this->accept($this->input($this->record()));
        $this->assertNull($this->execute($job));
        $this->assertSame(0, DatabaseNotification::count());
        $this->assertSame('completed', $this->state($job)->status);
        $delivery = Queue::pushed(SendQueuedNotifications::class)->sole();
        $this->assertSame(3, $delivery->tries);
        $this->assertSame(10, $delivery->backoff());
        $this->assertSame('operations', $delivery->connection);
        $this->assertSame('maintenance', $delivery->queue);
        $this->assertTrue($delivery->deleteWhenMissingModels);
        $failing = \Mockery::mock(ChannelManager::class);
        $failing->shouldReceive('sendNow')->once()->andThrow(new \RuntimeException('database unavailable'));
        try {
            $delivery->handle($failing);
            $this->fail('Delivery should fail.');
        } catch (\RuntimeException $e) {
            $this->assertSame('database unavailable', $e->getMessage());
        }
        $this->assertSame('completed', $this->state($job)->status);
        $this->assertSame(1, $calls);
        $delivery->handle(app(ChannelManager::class));
        $notification = DatabaseNotification::sole();
        $this->assertSame($job->operationId, $notification->id);
        $this->assertSame($job->operationId, $notification->data['operation_id']);
        $this->assertNull($notification->data['url']);
        $this->assertArrayNotHasKey('input', $notification->data);
        $notification->markAsRead();
        $read = $notification->fresh()->read_at->toISOString();
        $delivery->handle(app(ChannelManager::class));
        $this->assertSame(1, DatabaseNotification::count());
        $this->assertSame($read, $notification->fresh()->read_at->toISOString());
        $this->assertSame(1, $calls);
    }

    public function test_delivery_rechecks_panel_without_changing_completed_operation(): void
    {
        ActionResource::$rows = [$this->command()];
        $job = $this->accept($this->input($this->record()));
        $this->assertNull($this->execute($job));
        $delivery = Queue::pushed(SendQueuedNotifications::class)->sole();
        app()->instance(PanelRegistry::class, new PanelRegistry);
        try {
            $delivery->handle(app(ChannelManager::class));
            $this->fail('A removed Panel cannot receive feedback.');
        } catch (\InvalidArgumentException $exception) {
            $this->assertStringContainsString('Unknown panel', $exception->getMessage());
        }
        $this->assertSame(0, DatabaseNotification::count());
        $this->assertSame('completed', $this->state($job)->status);
    }

    public function test_operation_projection_is_personal_and_survives_removed_definition_and_notification(): void
    {
        ActionResource::$rows = [$this->command()];
        $post = $this->record();
        $job = $this->accept($this->input($post));
        $this->execute($job);
        Queue::pushed(SendQueuedNotifications::class)->sole()->handle(app(ChannelManager::class));
        $url = '/inbox/notifications/operations/'.$job->operationId;
        $this->getJson('/inbox/notifications')->assertJsonPath('items.0.operationUrl', $url);
        $this->getJson($url)->assertOk()->assertJsonPath('status', 'completed')->assertExactJson([
            'id' => $job->operationId, 'title' => 'run', 'status' => 'completed', 'createdAt' => $this->state($job)->created_at->toISOString(),
            'startedAt' => $this->state($job)->started_at->toISOString(), 'finishedAt' => $this->state($job)->finished_at->toISOString(),
            'result' => ['message' => 'Done', 'tone' => 'success', 'description' => null],
        ]);
        $this->getJson('/other-inbox/notifications/operations/'.$job->operationId)->assertNotFound();
        $this->getJson('/inbox/notifications/operations/absent')->assertNotFound();
        $this->deleteJson('/inbox/notifications/'.$job->operationId)->assertNoContent();
        $this->assertSame(1, Operation::count());
        ActionResource::$rows = [];
        $post->delete();
        $this->getJson($url)->assertOk();
        $other = AuthenticationUser::create(['email' => 'other@example.test', 'password' => 'unused']);
        $this->actingAs($other, 'panel')->getJson($url)->assertNotFound();
    }

    public function test_failure_feedback_uses_public_reason_and_captured_locale(): void
    {
        ActionResource::$rows = [$this->command()];
        $this->withHeader('X-Locale', 'it');
        $job = $this->accept($this->input($this->record()));
        ActionResource::$rows = [$this->command()->authorize('notPermitted')];
        $this->execute($job);
        $result = $this->state($job)->result;
        $this->assertSame('failed', $this->state($job)->status);
        $this->assertSame('error', $result['tone']);
        $this->assertSame(trans('laraloop::messages.not_allowed', locale: 'it'), $result['message']);
        $delivery = Queue::pushed(SendQueuedNotifications::class)->sole();
        $delivery->handle(app(ChannelManager::class));
        $this->assertSame($result['message'], DatabaseNotification::sole()->data['message']);
    }

    public function test_feedback_enqueue_failure_cannot_fail_completed_or_reexecute_action(): void
    {
        $calls = 0;
        ActionResource::$rows = [$this->command()->action(function () use (&$calls) {
            $calls++;
        })];
        $job = $this->accept($this->input($this->record()));
        Notification::shouldReceive('send')->once()->andThrow(new \RuntimeException('notification queue down'));
        $this->assertNull($this->execute($job));
        $job->failed(new \RuntimeException('late'));
        $this->execute($job);
        $this->assertSame('completed', $this->state($job)->status);
        $this->assertSame(1, $calls);
    }
}
