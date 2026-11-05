<?php

declare(strict_types=1);

namespace Laraloop\Actions;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laraloop\Http\ResourceAccess;

/** @internal Atomic HasMany writes using native model events, without Resource save hooks. */
final class HasManyAssociationCommand
{
    public function execute(ActionInvocation $invocation): void
    {
        $context = $invocation->relation ?? throw new \LogicException('A relation is required.');
        $relationship = $context->hasMany();
        $context->parent->getConnection()->transaction(function () use ($invocation, $context, $relationship): void {
            $action = $invocation->action;
            if ($action instanceof AssociateAction) {
                $access = app(ResourceAccess::class);
                $decision = $access->additionDecision($context->parent, $context->resource->resource->model());
                if ($decision->denied()) {
                    throw new ActionRejected(ResourceAccess::message($decision), 403, $invocation->origin);
                }
                $data = Validator::make($invocation->request->input('data', []), ['recordKeys' => ['required', 'array', 'list', 'min:1'], 'recordKeys.*' => ['required', 'string', 'distinct:strict']])->validate();
                $query = (new RelationCandidates($context, $action))->query();
                $model = $query->getModel();
                $records = $query->whereIn($model->qualifyColumn($model->getRouteKeyName()), $data['recordKeys'])->get();
                if (count($data['recordKeys']) !== $records->count()) {
                    throw ValidationException::withMessages(['recordKeys' => __('laraloop::messages.invalid_selection')]);
                }
                $records = $records->filter(fn (Model $record) => (string) $record->getAttribute($relationship->getForeignKeyName()) !== (string) $relationship->getParentKey());
                foreach ($records as $record) {
                    $decision = $access->decision('update', $record);
                    if ($decision->denied()) {
                        throw ValidationException::withMessages(['recordKeys' => ResourceAccess::message($decision)]);
                    }
                }
                foreach ($records as $record) {
                    if (! $context->save($record)) {
                        throw ValidationException::withMessages(['_action' => __('laraloop::messages.operation_failed')]);
                    }
                }
            } else {
                app(ActionResolver::class)->target($invocation);
                $subject = $invocation->subject;
                $records = $subject instanceof Collection ? $subject : ($subject instanceof Model ? new Collection([$subject]) : throw new \LogicException('Dissociate requires resolved records.'));
                foreach ($records as $record) {
                    $record->setAttribute($relationship->getForeignKeyName(), null);
                    if (! $record->save()) {
                        throw ValidationException::withMessages(['_action' => __('laraloop::messages.operation_failed')]);
                    }
                }
            }
        });
    }
}
