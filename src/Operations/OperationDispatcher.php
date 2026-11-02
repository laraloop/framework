<?php

declare(strict_types=1);

namespace Laraloop\Operations;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laraloop\Actions\ActionInvocation;
use LogicException;
use Throwable;

/** @internal Accept an invocation, then explicitly dispatch after the host transaction. */
final class OperationDispatcher
{
    /** @return array{string, ?string, Model&Authenticatable} */
    public function validate(ActionInvocation $invocation): array
    {
        $actor = $invocation->request->user();
        if (! $invocation->panel->hasDatabaseNotifications() || ! $actor instanceof Model
            || ! $actor->exists || ! in_array(Notifiable::class, class_uses_recursive($actor), true)) {
            throw new LogicException('Queued actions require Panel notifications and a persisted notifiable actor.');
        }
        OperationContext::actor($invocation->panel->guard(), $actor->getMorphClass(), (string) $actor->getAuthIdentifier());
        $connection = $invocation->action->queueConnection() ?? config('queue.default');
        if (! is_string($connection) || ! in_array(config("queue.connections.{$connection}.driver"), ['database', 'redis', 'sqs', 'beanstalkd'], true)) {
            throw new LogicException('Queued actions require an asynchronous worker connection.');
        }

        return [$connection, $invocation->action->queueName(), $actor];
    }

    /** @param array<string, mixed> $data */
    public function dispatch(ActionInvocation $invocation, array $data): Operation
    {
        [$connection, $queue, $actor] = $this->validate($invocation);
        $this->validateData($data);
        $operation = Operation::query()->create([
            'id' => (string) Str::uuid(), 'panel_key' => $invocation->panel->key(),
            'actor_type' => $actor->getMorphClass(), 'actor_id' => (string) $actor->getAuthIdentifier(),
            'guard' => $invocation->panel->guard(), 'locale' => app()->getLocale(),
            'resource_key' => $invocation->resource->key(), 'action_group' => $invocation->action->group(),
            'action_key' => $invocation->action->name,
            'title' => $invocation->action->labelText($invocation->subject instanceof Model ? $invocation->subject : null),
            'status' => 'queued',
        ]);
        $payload = ['input' => [...$invocation->input, 'data' => $data]];
        if ($invocation->relation !== null) {
            $payload['related'] = ['resource' => $invocation->relation->parentResource->key(),
                'record' => (string) $invocation->relation->parent->getRouteKey(), 'relation' => $invocation->relation->definition->name];
        }
        $job = (new RunAction((string) $operation->getKey(), $payload))->onConnection($connection)->onQueue($queue)->beforeCommit();
        $dispatch = function () use ($job, $operation): void {
            try {
                app(Dispatcher::class)->dispatch($job);
            } catch (Throwable $exception) {
                try {
                    $operation->finish('failed', ['message' => trans('laraloop::operations.failed', locale: $operation->getAttribute('locale')), 'tone' => 'error', 'description' => null]);
                } catch (Throwable $storageFailure) {
                    report($storageFailure);
                }
                report($exception);
                throw $exception;
            }
        };
        $database = $operation->getConnection();
        $database->transactionLevel() > 0 ? $database->afterCommit($dispatch) : $dispatch();

        return $operation;
    }

    private function validateData(mixed $value): void
    {
        if (is_array($value)) {
            foreach ($value as $item) {
                $this->validateData($item);
            }
        } elseif (! (is_null($value) || is_bool($value) || is_string($value) || is_int($value) || is_float($value) && is_finite($value))) {
            throw new LogicException('Queued action parameters must be simple JSON values.');
        }
    }
}
