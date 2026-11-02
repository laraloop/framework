<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use App\Services\RecalculatePostMetrics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laraloop\Operations\Operation;
use Laraloop\Operations\RunAction;
use Tests\TestCase;

class QueuedActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_defers_metrics_and_keeps_service_idempotent(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $user->id, 'description' => 'These are four words.']);
        Queue::fake();
        $this->actingAs($user)->post('/operations-demo/posts/_actions/recalculate', ['target' => ['kind' => 'record', 'recordKey' => (string) $post->id], 'origin' => ['page' => 'index', 'query' => ['filters' => '[]', 'page' => 1]]])->assertRedirect()->assertSessionDoesntHaveErrors(errorBag: 'laraloopAction');
        Queue::assertPushed(RunAction::class, fn ($job) => $job->connection === 'database' && $job->queue === 'laraloop-operations-demo');
        $this->assertNull($post->fresh()->word_count);
        $this->assertSame('queued', Operation::sole()->status);
        app(RecalculatePostMetrics::class)->run($post);
        app(RecalculatePostMetrics::class)->run($post);
        $this->assertSame(4, $post->fresh()->word_count);
    }
}
