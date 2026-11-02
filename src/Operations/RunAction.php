<?php

declare(strict_types=1);

namespace Laraloop\Operations;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Laraloop\Actions\ActionRejected;
use Laraloop\Actions\ActionResolver;
use Laraloop\Forms\FormContext;
use Laraloop\Panels\PanelRegistry;
use LogicException;
use Throwable;

/** @internal One attempt at the whole command; notification retries are independent. */
final class RunAction implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public bool $failOnTimeout = true;

    /** @param array<string, mixed> $payload */
    public function __construct(public readonly string $operationId, public readonly array $payload) {}

    public function handle(ActionResolver $resolver, OperationContext $context): void
    {
        $operation = Operation::query()->findOrFail($this->operationId);
        if (! $operation->start()) {
            return;
        }
        $context->run($operation, $this->payload, function (Request $request) use ($operation, $resolver): void {
            $invocation = $resolver->definition($request);
            if (! $invocation->action->isQueued() || $invocation->action->group() !== $operation->getAttribute('action_group')
                || $invocation->resource->key() !== $operation->getAttribute('resource_key')) {
                throw new ActionRejected(__('laraloop::operations.unavailable'), 403);
            }
            $resolver->target($invocation);
            $form = $invocation->action->parameterForm($invocation->subject);
            $data = $form?->validate(new FormContext('action'), $this->payload['input']['data']) ?? [];
            $response = $invocation->action->run($invocation->subject, $data);
            if ($response !== null) {
                throw new LogicException('Queued actions must return null.');
            }
            $operation->finish('completed', [
                'message' => $invocation->action->successText(),
                'tone' => $invocation->excluded > 0 ? 'warning' : 'success',
                'description' => $invocation->excluded > 0 ? trans_choice('laraloop::messages.excluded_by_policy', $invocation->excluded, ['count' => $invocation->excluded]) : null,
            ]);
        });
        $this->notify($operation->refresh());
    }

    public function failed(?Throwable $exception): void
    {
        $operation = Operation::query()->find($this->operationId);
        if ($operation === null) {
            return;
        }
        $message = Lang::get('laraloop::operations.failed', [], $operation->getAttribute('locale'));
        if ($exception instanceof ActionRejected) {
            $message = $exception->getMessage();
        } elseif ($exception instanceof AuthorizationException) {
            $message = $exception->getMessage() !== 'This action is unauthorized.' ? $exception->getMessage() : Lang::get('laraloop::messages.not_allowed', [], $operation->getAttribute('locale'));
        } elseif ($exception instanceof ValidationException) {
            $message = Lang::get('laraloop::operations.parameters_changed', [], $operation->getAttribute('locale'));
        }
        if ($operation->finish('failed', ['message' => $message, 'tone' => 'error', 'description' => null])) {
            $this->notify($operation->refresh());
        }
    }

    private function notify(Operation $operation): void
    {
        try {
            $panel = app(PanelRegistry::class)->get($operation->getAttribute('panel_key'));
            if (! $panel->hasDatabaseNotifications() || $panel->guard() !== $operation->getAttribute('guard')) {
                throw new LogicException('The Operation notification Panel is no longer available.');
            }
            $actor = OperationContext::actor($panel->guard(), $operation->getAttribute('actor_type'), $operation->getAttribute('actor_id'));
            $result = $operation->getAttribute('result');
            $notification = (new OperationNotification($this->operationId, $panel::class, $result))
                ->onConnection($this->connection)->onQueue($this->queue)->locale($operation->getAttribute('locale'));
            Notification::send($actor, $notification);
        } catch (Throwable $exception) {
            // Delivery failure cannot change the persisted outcome or repeat host effects.
            report($exception);
        }
    }
}
