<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Http\Request;
use Laraloop\Panels\Panel;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Resources\ResourceConfiguration;

final class ResourceContext
{
    public function __construct(private readonly PanelRegistry $panels, private readonly ResourceAccess $access) {}

    /** @return array{Panel, ResourceConfiguration} */
    public function resolve(Request $request): array
    {
        $panel = $this->panels->get((string) $request->route('_laraloop_panel'));
        $config = $this->panels->resource($panel->key(), (string) $request->route('_laraloop_resource'));
        $this->access->authorize('viewAny', $config->resource->model());

        return [$panel, $config];
    }

    public function record(Request $request, ResourceConfiguration $config, string $key, bool $includeTrashed = false): Model
    {
        return $this->recordFromQuery($config->newQuery($request), $key, $includeTrashed);
    }

    /** @param Builder<Model>|Relation<Model, Model, mixed> $query */
    public function recordFromQuery(Builder|Relation $query, string $key, bool $includeTrashed = false): Model
    {

        $model = $query instanceof Relation ? $query->getRelated() : $query->getModel();
        if (in_array(SoftDeletes::class, class_uses_recursive($model), true) && method_exists($model, 'getQualifiedDeletedAtColumn')) {
            if ($includeTrashed) {
                $query->withoutGlobalScope(SoftDeletingScope::class);
            } else {
                // Edit and custom commands stay active-only even when the host includes trashed.
                $query->whereNull($model->getQualifiedDeletedAtColumn());
            }
        }

        return $query->where($model->qualifyColumn($model->getRouteKeyName()), $key)->firstOrFail();
    }

    public function url(Panel $panel, ResourceConfiguration $config, string $operation, ?Model $record = null, ?string $action = null, ?string $relation = null): string
    {
        $parameters = $record === null ? [] : ['record' => $record->getRouteKey()];
        if ($action !== null) {
            $parameters['action'] = $action;
        }

        if ($relation !== null) {
            $parameters['relation'] = $relation;
        }

        return route($config->routeName($panel->key(), $operation), $parameters, false);
    }
}
