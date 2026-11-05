<?php

declare(strict_types=1);

namespace Laraloop\Actions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Laraloop\Actions\Data\ActionFormData;
use Laraloop\Forms\FormContext;
use Laraloop\Notifications\Notification;
use Laraloop\Operations\OperationDispatcher;
use Throwable;

final class ActionRunner
{
    public function __construct(private readonly ActionResolver $resolver) {}

    public function prepare(Request $request): ActionFormData
    {
        $invocation = $this->resolveInvocation($request);
        if ($invocation->action->isQueued()) {
            app(OperationDispatcher::class)->validate($invocation);
        }
        $action = $invocation->action;
        $subject = $invocation->subject;
        $excluded = $invocation->excluded;
        abort_unless($action->hasForm(), 404);
        $form = $action->parameterForm($subject);

        return new ActionFormData($action->name, $form?->toData(new FormContext('action'), $action->initialValues($subject)), $action->dialogData($subject instanceof Model ? $subject : null, $form !== null), $excluded);
    }

    public function execute(Request $request): RedirectResponse
    {
        $invocation = $this->resolveInvocation($request);
        $action = $invocation->action;
        $subject = $invocation->subject;
        $origin = $invocation->origin;
        $excluded = $invocation->excluded;
        $successOrigin = $invocation->successOrigin;
        $flash = Inertia::getFlashed();
        try {
            $form = $action->parameterForm($subject);
            $data = $form?->validate(new FormContext('action'), $request->input('data', [])) ?? [];
            if ($action->isQueued()) {
                $operation = app(OperationDispatcher::class)->dispatch($invocation, $data);
                $message = __('laraloop::operations.queued_toast');
                $queued = static fn () => Notification::make($message)->success()->toast();
                $connection = $operation->getConnection();
                // Registered after dispatch: a rollback or a dispatch exception cannot announce success.
                $connection->transactionLevel() > 0 ? $connection->afterCommit($queued) : $queued();

                return redirect($origin);
            }
            if ($action instanceof AttachAction || $action instanceof DetachAction) {
                app(RelationCommand::class)->execute($invocation);
                $excluded = $invocation->excluded;
                $response = null;
            } elseif ($action instanceof AssociateAction || $action instanceof DissociateAction) {
                app(HasManyAssociationCommand::class)->execute($invocation);
                $excluded = $invocation->excluded;
                $response = null;
            } else {
                $response = $action->run($subject, $data);
            }
            if ($response !== null && ! $response instanceof RedirectResponse) {
                throw new \LogicException('An action must return null or a RedirectResponse.');
            }
        } catch (Throwable $exception) {
            // Remove only feedback produced by this attempt, including before a partial failure.
            Inertia::pullFlashed();
            Inertia::flash($flash);
            if ($exception instanceof ActionRejected) {
                return redirect($origin)->withErrors(['_action' => $exception->getMessage()], 'laraloopAction');
            }
            if ($exception instanceof ValidationException) {
                return redirect($origin)->withErrors($exception->validator, 'laraloopAction');
            }
            throw $exception;
        }
        if (! isset(Inertia::getFlashed()['laraloop']['toast'])) {
            Notification::make($action->successText())->success()->toast();
        }
        if ($excluded > 0) {
            Notification::make(trans_choice('laraloop::messages.excluded_by_policy', $excluded, ['count' => $excluded]))->warning()->banner();
        }

        return $response ?? redirect($successOrigin);
    }

    private function resolveInvocation(Request $request): ActionInvocation
    {
        try {
            $invocation = $this->resolver->definition($request);
            if (! ($invocation->action instanceof RecordPickerAction || $invocation->action instanceof DetachAction || $invocation->action instanceof DissociateAction) && (! $invocation->action->isQueued() || $invocation->selection === null)) {
                $this->resolver->target($invocation);
            }

            return $invocation;
        } catch (ActionRejected $exception) {
            if ($exception->origin === null) {
                if ($request->isMethod('GET')) {
                    throw new HttpResponseException(response()->json(['message' => $exception->getMessage(), 'errors' => ['_action' => $exception->errors]], 422));
                }
                abort(400, $exception->getMessage());
            }
            if ($request->isMethod('GET')) {
                throw new HttpResponseException(response()->json(['message' => $exception->getMessage(), ...($exception->status === 422 ? ['errors' => ['_action' => [$exception->getMessage()]]] : [])], $exception->status));
            }
            throw new HttpResponseException(redirect($exception->origin)->withErrors(['_action' => $exception->getMessage()], 'laraloopAction'));
        }
    }
}
