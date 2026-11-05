<?php

declare(strict_types=1);

namespace Laraloop\Actions;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laraloop\Http\ResourceAccess;

/** @internal Atomic pivot commands; never run Resource save hooks. */
final class RelationCommand
{
    public function execute(ActionInvocation $invocation): void
    {
        $context = $invocation->relation ?? throw new \LogicException('A relation is required.');
        $relationship = $context->relationship;
        if (! $relationship instanceof BelongsToMany) {
            throw new \LogicException('Pivot commands require a BelongsToMany relation.');
        }
        $context->parent->getConnection()->transaction(function () use ($invocation, $context, $relationship): void {
            if ($invocation->action instanceof AttachAction) {
                $data = Validator::make($invocation->request->input('data', []), ['recordKeys' => ['required', 'array', 'list', 'min:1'], 'recordKeys.*' => ['required', 'string', 'distinct:strict']])->validate();
                $query = (new RelationCandidates($context, $invocation->action))->query();
                $model = $query->getModel();
                $records = $query->whereIn($model->qualifyColumn($model->getRouteKeyName()), $data['recordKeys'])->get();
                if (count($data['recordKeys']) !== $records->count()) {
                    throw ValidationException::withMessages(['recordKeys' => __('laraloop::messages.invalid_selection')]);
                }
                $candidateKeys = $records->map(fn (Model $record) => $record->getAttribute($relationship->getRelatedKeyName()))->all();
                $existing = $relationship->newPivotQuery()->whereIn($relationship->getRelatedPivotKeyName(), $candidateKeys)->pluck($relationship->getRelatedPivotKeyName())->map(fn ($key) => (string) $key)->all();
                $keys = [];
                foreach ($records as $record) {
                    $key = $record->getAttribute($relationship->getRelatedKeyName());
                    if (in_array((string) $key, $existing, true)) {
                        continue;
                    }
                    $decision = app(ResourceAccess::class)->relationshipDecision('attach', $context->parent, $record);
                    if ($decision->denied()) {
                        throw ValidationException::withMessages(['recordKeys' => ResourceAccess::message($decision)]);
                    }
                    $keys[] = $key;
                }
                if ($keys !== []) {
                    $relationship->syncWithoutDetaching($keys);
                }
            } else {
                app(ActionResolver::class)->target($invocation);
                $subject = $invocation->subject;
                $records = $subject instanceof Collection ? $subject : ($subject instanceof Model ? new Collection([$subject]) : throw new \LogicException('Detach requires resolved records.'));
                $keys = [];
                foreach ($records as $record) {
                    $keys[] = $record->getAttribute($relationship->getRelatedKeyName());
                }
                if ($keys !== []) {
                    $relationship->detach($keys);
                }
            }
        });
    }
}
