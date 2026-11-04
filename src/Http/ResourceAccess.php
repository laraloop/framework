<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Database\Eloquent\Model;

final class ResourceAccess
{
    public function __construct(private readonly Gate $gate) {}

    /** @param class-string<Model>|Model $subject */
    public function decision(string $ability, string|Model $subject, bool $useActionFallback = false): Response
    {
        $policy = $this->gate->getPolicyFor($subject);
        if ($policy === null) {
            return Response::deny(__('laraloop::messages.not_allowed'));
        }
        // raw() preserves a missing decision, unlike allows()/inspect().
        $result = $this->gate->raw($ability, $subject);
        if ($result !== null) {
            return $result instanceof Response ? $result : ($result ? Response::allow() : Response::deny(__('laraloop::messages.not_allowed')));
        }

        if (! method_exists($policy, $ability)) {
            if ($ability === 'viewAny') {
                return Response::allow();
            }
            $fallback = $useActionFallback ? match ($ability) {
                'runAction' => 'update',
                'runDestructiveAction' => 'delete',
                default => null,
            } : null;
            if ($fallback !== null) {
                return $this->decision($fallback, $subject);
            }
        }

        return Response::deny(__('laraloop::messages.not_allowed'));
    }

    /** @param class-string<Model> $relatedModel */
    public function additionDecision(Model $parent, string $relatedModel): Response
    {
        $policy = $this->gate->getPolicyFor($parent);
        if ($policy === null) {
            return Response::deny(__('laraloop::messages.not_allowed'));
        }
        $ability = 'add'.class_basename($relatedModel);
        $result = $this->gate->raw($ability, $parent);
        if ($result !== null) {
            return $result instanceof Response ? $result : ($result ? Response::allow() : Response::deny(__('laraloop::messages.not_allowed')));
        }

        return method_exists($policy, $ability) ? Response::deny(__('laraloop::messages.not_allowed')) : Response::allow();
    }

    /** Authorize both directions without reauthorizing unchanged associations. */
    public function relationshipDecision(string $operation, Model $source, Model $target): Response
    {
        if (! in_array($operation, ['attach', 'detach'], true)) {
            throw new \InvalidArgumentException('Expected attach or detach.');
        }
        foreach ([[$source, $target], [$target, $source]] as [$subject, $related]) {
            $policy = $this->gate->getPolicyFor($subject);
            if ($policy === null) {
                return Response::deny(__('laraloop::messages.not_allowed'));
            }
            $ability = $operation.class_basename($related);
            $result = $this->gate->raw($ability, [$subject, $related]);
            $decision = $result instanceof Response ? $result : ($result === null
                ? (method_exists($policy, $ability) ? Response::deny() : Response::allow())
                : ($result ? Response::allow() : Response::deny()));
            if ($decision->denied()) {
                return $decision;
            }
        }

        return Response::allow();
    }

    public static function message(Response $decision): string
    {
        $message = $decision->message();

        return is_string($message) && $message !== '' ? $message : __('laraloop::messages.not_allowed');
    }

    /** @param class-string<Model>|Model $subject */
    public function allows(string $ability, string|Model $subject, bool $useActionFallback = false): bool
    {
        return $this->decision($ability, $subject, $useActionFallback)->allowed();
    }

    /** @param class-string<Model>|Model $subject */
    public function authorize(string $ability, string|Model $subject): void
    {
        $this->decision($ability, $subject)->authorize();
    }
}
