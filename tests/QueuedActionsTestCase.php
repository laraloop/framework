<?php

namespace Laraloop\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Laraloop\Actions\Action;
use Laraloop\Operations\Operation;
use Laraloop\Operations\RunAction;
use Laraloop\Tests\Fixtures\Post;
use Throwable;

abstract class QueuedActionsTestCase extends DatabaseNotificationsTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        (require __DIR__.'/../database/migrations/2026_11_02_000000_create_laraloop_operations_table.php')->up();
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('panel')->nullable();
            $table->boolean('manage_posts')->nullable();
            $table->boolean('view_posts')->nullable();
        });
        config(['queue.connections.operations' => ['driver' => 'database', 'connection' => null, 'table' => 'jobs', 'queue' => 'default', 'retry_after' => 90]]);
        Queue::fake();
        $this->actingAs($this->member(), 'panel');
    }

    protected function command(string $name = 'run'): Action
    {
        return Action::make($name)->authorize('update')->queue('operations', 'maintenance')->successMessage('Done')->action(function (Post $post) {
            $post->update(['status' => 'published']);
        });
    }

    protected function input(?Post $post = null, ?array $selection = null, string $page = 'index'): array
    {
        return ['target' => $selection !== null ? ['kind' => 'bulk', 'selection' => $selection] : ($post !== null ? ['kind' => 'record', 'recordKey' => (string) $post->getRouteKey()] : ['kind' => 'standalone']),
            'origin' => ['page' => $page, ...($page === 'index' ? ['query' => ['filters' => '[]', 'sort' => null, 'page' => 1]] : [])]];
    }

    protected function accept(array $input, string $path = '/inbox/actions/_actions/run'): RunAction
    {
        $before = Operation::count();
        $this->post($path, $input)->assertRedirect()->assertSessionDoesntHaveErrors(errorBag: 'laraloopAction');
        $this->assertSame($before + 1, Operation::count());

        return Queue::pushed(RunAction::class)->last();
    }

    protected function execute(RunAction $job): ?Throwable
    {
        try {
            app()->call([$job, 'handle']);

            return null;
        } catch (Throwable $e) {
            $job->failed($e);

            return $e;
        }
    }

    protected function state(RunAction $job): Operation
    {
        return Operation::findOrFail($job->operationId);
    }
}
