<?php

declare(strict_types=1);

namespace Laraloop\Operations;

use Closure;
use Illuminate\Auth\AuthManager;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Request as RequestFacade;
use Laraloop\Actions\ActionRejected;
use Laraloop\Panels\PanelRegistry;
use LogicException;

/** @internal Temporary worker identity and semantic request, never a browser session. */
final class OperationContext
{
    /** @return Model&Authenticatable */
    public static function actor(string $guard, string $type, string $id, ?string $locale = null): Model
    {
        $provider = app(AuthManager::class)->createUserProvider(config("auth.guards.{$guard}.provider"));
        $actor = $provider?->retrieveById($id);
        if (! $actor instanceof Model || ! $actor->exists
            || $actor->getMorphClass() !== $type || (string) $actor->getAuthIdentifier() !== $id
            || ! in_array(Notifiable::class, class_uses_recursive($actor), true)) {
            throw new ActionRejected(trans('laraloop::operations.unavailable', locale: $locale), 403);
        }

        return $actor;
    }

    /** @param array<string, mixed> $payload */
    public function run(Operation $operation, array $payload, Closure $callback): void
    {
        $registry = app(PanelRegistry::class);
        $panel = $registry->get($operation->getAttribute('panel_key'));
        if (! $panel->hasDatabaseNotifications() || $panel->guard() !== $operation->getAttribute('guard')) {
            throw new ActionRejected(trans('laraloop::operations.unavailable', locale: $operation->getAttribute('locale')), 403);
        }
        $actor = self::actor($panel->guard(), $operation->getAttribute('actor_type'), $operation->getAttribute('actor_id'), $operation->getAttribute('locale'));
        $related = $payload['related'] ?? null;
        $resource = $registry->resource($panel->key(), $related['resource'] ?? $operation->getAttribute('resource_key'));
        $parameters = ['action' => $operation->getAttribute('action_key')];
        if ($related !== null) {
            $parameters += ['record' => $related['record'], 'relation' => $related['relation']];
        }
        $name = $resource->routeName($panel->key(), ($related === null ? '' : 'relation.').'actions.execute');
        $request = Request::create(route($name, $parameters), 'POST', $payload['input']);
        $definition = app('router')->getRoutes()->getByName($name) ?? throw new LogicException('The Operation route is no longer available.');
        $route = clone $definition;
        $route->bind($request);
        $request->setRouteResolver(fn () => $route);
        $request->setUserResolver(fn () => $actor);
        $auth = app(AuthManager::class);
        $guard = $auth->guard($panel->guard());
        $previousUser = $guard->hasUser() ? $guard->user() : null;
        if ($previousUser === null && ! method_exists($guard, 'forgetUser')) {
            throw new LogicException('The queue guard must support clearing its temporary user.');
        }
        $previousGuard = $auth->getDefaultDriver();
        $previousResolver = $auth->userResolver();
        $previousRequest = app('request');
        $previousLocale = app()->getLocale();
        try {
            app()->setLocale($operation->getAttribute('locale'));
            app()->instance('request', $request);
            RequestFacade::clearResolvedInstance('request');
            $auth->shouldUse($panel->guard());
            $guard->setUser($actor);
            Gate::authorize('accessLaraloopPanel', $panel);
            $callback($request);
        } finally {
            $previousUser === null ? $guard->forgetUser() : $guard->setUser($previousUser);
            $auth->shouldUse($previousGuard);
            $auth->resolveUsersUsing($previousResolver);
            app()->instance('request', $previousRequest);
            RequestFacade::clearResolvedInstance('request');
            app()->setLocale($previousLocale);
        }
    }
}
