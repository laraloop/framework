<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Illuminate\Database\Eloquent\Model;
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

    public function record(Request $request, ResourceConfiguration $config, string $key): Model
    {
        $query = $config->newQuery($request);

        return $query->where($query->getModel()->qualifyColumn($query->getModel()->getRouteKeyName()), $key)->firstOrFail();
    }

    public function url(Panel $panel, ResourceConfiguration $config, string $operation, ?Model $record = null, ?string $action = null): string
    {
        $parameters = $record === null ? [] : ['record' => $record->getRouteKey()];
        if ($action !== null) {
            $parameters['action'] = $action;
        }

        return route($config->routeName($panel->key(), $operation), $parameters, false);
    }
}
