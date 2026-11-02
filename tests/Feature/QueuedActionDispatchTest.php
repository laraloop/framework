<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;
use Laraloop\Actions\Action;
use Laraloop\Actions\ViewAction;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\LaraloopServiceProvider;
use Laraloop\Operations\Operation;
use Laraloop\Operations\RunAction;
use Laraloop\Tests\Fixtures\ActionResource;
use Laraloop\Tests\Fixtures\Post;
use Laraloop\Tests\QueuedActionsTestCase;

class QueuedActionDispatchTest extends QueuedActionsTestCase
{
    public function test_operation_schema_is_explicitly_publishable(): void
    {
        $paths = ServiceProvider::pathsToPublish(LaraloopServiceProvider::class, 'laraloop-operations-migrations');
        $this->assertCount(1, $paths);
        $source = array_key_first($paths);
        $this->assertFileExists($source);
        $this->assertSame(database_path('migrations/'.basename($source)), $paths[$source]);
        $this->assertTrue(Schema::hasColumns('laraloop_operations', ['id', 'actor_type', 'actor_id', 'status', 'result', 'started_at', 'finished_at']));
    }

    public function test_acceptance_persists_only_public_metadata_and_defers_effects(): void
    {
        $post = $this->record();
        ActionResource::$rows = [$this->command()];
        $job = $this->accept($this->input($post));
        $operation = $this->state($job);
        $this->assertSame('queued', $operation->status);
        $this->assertSame('draft', $post->fresh()->status);
        $this->assertNull($operation->started_at);
        $this->assertNull($operation->result);
        $this->assertSame('panel', $operation->guard);
        $this->assertSame('1', $operation->actor_id);
        $this->assertSame('Table.rowActions', $operation->action_group);
        $this->assertSame('maintenance', $job->queue);
        $this->assertSame('operations', $job->connection);
        $this->assertSame('Action queued', Inertia::getFlashed()['laraloop']['toast']['message']);
        $this->assertSame($job->payload, unserialize(serialize($job))->payload);
        $this->assertArrayNotHasKey('sort', $job->payload['input']['origin']['query']);
        $this->assertArrayNotHasKey('data', $operation->getAttributes());
    }

    public function test_bulk_preparation_and_acceptance_do_not_load_records(): void
    {
        $this->record();
        ActionResource::$bulk = [$this->command()->form(Form::make()->schema([Text::make('note')->rules(['required'])]))->fillForm(['note' => 'initial'])];
        $input = $this->input(selection: ['mode' => 'all', 'excluded' => []]);
        $loaded = 0;
        Post::retrieved(function () use (&$loaded) {
            $loaded++;
        });
        $this->getJson('/inbox/actions/_actions/run/form?'.http_build_query($input))->assertOk()->assertJsonPath('form.values.note', 'initial');
        $this->accept([...$input, 'data' => ['note' => 'validated', 'private' => 'discarded']]);
        $this->assertSame(0, $loaded);
        $this->assertSame(['note' => 'validated'], Queue::pushed(RunAction::class)->last()->payload['input']['data']);
    }

    public function test_invalid_invocations_forms_and_denials_never_queue(): void
    {
        $post = $this->record();
        ActionResource::$rows = [$this->command()->form(Form::make()->schema([Text::make('note')->rules(['required'])]))];
        $this->post('/inbox/actions/_actions/run', $this->input($post))->assertSessionHasErrors('note', errorBag: 'laraloopAction');
        $this->post('/inbox/actions/_actions/run', $this->input($post, page: 'detail'))->assertNotFound();
        $input = $this->input($post);
        $input['origin']['query']['sort'] = 'unknown';
        $this->post('/inbox/actions/_actions/run', $input)->assertBadRequest();
        auth('panel')->user()->update(['manage_posts' => false]);
        $this->post('/inbox/actions/_actions/run', [...$this->input($post), 'data' => ['note' => 'yes']])->assertSessionHasErrors('_action', errorBag: 'laraloopAction');
        Queue::assertNothingPushed();
        $this->assertSame(0, Operation::count());
    }

    public function test_definition_rejects_links_and_collection_dependent_forms(): void
    {
        foreach ([ViewAction::make()->queue(), $this->command()->form(fn () => Form::make()), $this->command()->fillForm(fn () => [])] as $action) {
            try {
                Action::definitions([$action], $action instanceof ViewAction ? 'Table.rowActions' : 'Table.bulkActions');
                $this->fail('Invalid queue configuration accepted.');
            } catch (\InvalidArgumentException $e) {
                $this->assertStringContainsString('Invalid action configuration', $e->getMessage());
            }
        }
        foreach (['sync', 'null', 'deferred', 'background', 'failover', 'missing'] as $driver) {
            config(['queue.connections.bad' => ['driver' => $driver]]);
            ActionResource::$rows = [$this->command()->queue('bad')];
            $this->withoutExceptionHandling();
            try {
                $this->post('/inbox/actions/_actions/run', $this->input($this->record()));
                $this->fail('Unsupported driver accepted.');
            } catch (\LogicException $e) {
                $this->assertStringContainsString('asynchronous', $e->getMessage());
            }
        }
        $this->assertSame(0, Operation::count());
    }

    public function test_commit_and_rollback_control_explicit_dispatch(): void
    {
        ActionResource::$rows = [$this->command()];
        $post = $this->record();
        Inertia::pullFlashed();
        DB::beginTransaction();
        $this->post('/inbox/actions/_actions/run', $this->input($post))->assertRedirect();
        $this->assertArrayNotHasKey('laraloop', Inertia::getFlashed());
        $this->assertSame(1, Operation::count());
        Queue::assertNothingPushed();
        DB::rollBack();
        $this->assertSame(0, Operation::count());
        Queue::assertNothingPushed();
        DB::beginTransaction();
        $this->post('/inbox/actions/_actions/run', $this->input($post))->assertRedirect();
        Queue::assertNothingPushed();
        DB::commit();
        Queue::assertPushed(RunAction::class, 1);
        $this->assertSame('Action queued', Inertia::getFlashed()['laraloop']['toast']['message']);
    }

    public function test_dispatch_failure_inside_after_commit_is_recorded_and_rethrown(): void
    {
        ActionResource::$rows = [$this->command()];
        $post = $this->record();
        $bus = \Mockery::mock(Dispatcher::class);
        $bus->shouldReceive('dispatch')->once()->andThrow(new \RuntimeException('queue unavailable'));
        app()->instance(Dispatcher::class, $bus);
        DB::beginTransaction();
        $this->post('/inbox/actions/_actions/run', $this->input($post))->assertRedirect();
        try {
            DB::commit();
            $this->fail('Dispatch must fail.');
        } catch (\RuntimeException $e) {
            $this->assertSame('queue unavailable', $e->getMessage());
        }
        $this->assertArrayNotHasKey('laraloop', Inertia::getFlashed());
        $this->assertSame('failed', Operation::first()->status);
        $this->assertSame('draft', $post->fresh()->status);
    }

    public function test_non_serializable_parameters_and_unrecoverable_actor_are_not_accepted(): void
    {
        $this->withoutExceptionHandling();
        // An extension Field can validate opaque values; the queue boundary still rejects them.
        $field = new class('note') extends Text
        {
            protected function structuralRules(?FormContext $context = null): array
            {
                return [];
            }
        };
        ActionResource::$rows = [$this->command()->form(Form::make()->schema([$field->rules(['present'])]))];
        foreach ([new \stdClass, INF, ['nested' => new \stdClass]] as $value) {
            try {
                $this->post('/inbox/actions/_actions/run', [...$this->input($this->record()), 'data' => ['note' => $value]]);
                $this->fail('Non-JSON parameters accepted.');
            } catch (\LogicException $e) {
                $this->assertStringContainsString('simple JSON', $e->getMessage());
            }
        }
        ActionResource::$rows = [$this->command()];
        $this->actingAs($this->user(), 'panel');
        try {
            $this->post('/inbox/actions/_actions/run', $this->input($this->record()));
            $this->fail('Unpersisted actor accepted.');
        } catch (\LogicException $e) {
            $this->assertStringContainsString('persisted notifiable', $e->getMessage());
        }
        Queue::assertNothingPushed();
        $this->assertSame(0, Operation::count());
    }

    public function test_immediate_dispatch_failure_does_not_flash_queued_success(): void
    {
        $this->withoutExceptionHandling();
        ActionResource::$rows = [$this->command()];
        $post = $this->record();
        $bus = \Mockery::mock(Dispatcher::class);
        $bus->shouldReceive('dispatch')->once()->andThrow(new \RuntimeException('queue unavailable'));
        app()->instance(Dispatcher::class, $bus);
        Inertia::pullFlashed();
        try {
            $this->post('/inbox/actions/_actions/run', $this->input($post));
            $this->fail('Dispatch must fail.');
        } catch (\RuntimeException $e) {
            $this->assertSame('queue unavailable', $e->getMessage());
        }
        $this->assertArrayNotHasKey('laraloop', Inertia::getFlashed());
        $this->assertSame('failed', Operation::sole()->status);
        $this->assertSame('draft', $post->fresh()->status);
    }
}
