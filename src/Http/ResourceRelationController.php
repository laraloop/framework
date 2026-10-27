<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laraloop\Actions\ActionPresenter;
use Laraloop\Actions\ViewAction;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Relations\RelationQuery;
use Laraloop\Tables\Query\TableQuery;

final class ResourceRelationController
{
    public function __construct(private readonly ResourceContext $context, private readonly ResourceAccess $access, private readonly PanelRegistry $panels, private readonly ResourceRecordData $pages, private readonly RelationQuery $queries, private readonly ActionPresenter $actions) {}

    public function __invoke(Request $request): Response
    {
        [$panel, $config] = $this->context->resolve($request);
        $record = $this->context->record($request, $config, (string) $request->route('record'));
        $this->access->authorize('view', $record);
        $relations = $config->resource->relationDefinitions();
        $name = (string) $request->route('relation');
        abort_unless(isset($relations[$name]), 404);
        $relation = $relations[$name];
        $child = $this->panels->resolveResource($panel->key(), $relation->resourceClass(), $relation->registration());
        $this->access->authorize('viewAny', $child->resource->model());
        $definition = $relation->tableDefinition($child)->searchable([])->filters([]);
        $criteria = new TableQuery($definition, array_intersect_key($request->query(), array_flip(['sort', 'page', 'per_page'])));
        $table = null;
        if ($criteria->data->valid()) {
            $query = $this->queries->resolve($relation, $record, $child, $request);
            $criteria->apply($query);
            $records = $query->paginate($criteria->perPage, page: $criteria->page);
            $table = $definition->toData($records->items(), ['page' => $records->currentPage(), 'perPage' => $records->perPage(), 'total' => $records->total()]);
            $view = ViewAction::make()->icon('laraloop:view')->iconButton();
            foreach ($records->items() as $index => $item) {
                $table->rows[$index]->actions = $this->actions->forPage(['view' => $view], $panel, $child, 'index', 'record', $item);
            }
        }

        return Inertia::render('ResourceRelation', [
            ...$this->pages->forRecord($panel, $config, $record, $relations, $name),
            'relation' => ['key' => $name, 'label' => $relation->getLabel(), 'resourceKey' => $child->key(), 'url' => $this->context->url($panel, $config, 'relation', $record, relation: $name)],
            'table' => $table?->toArray(), 'tableQuery' => array_intersect_key($criteria->data->toArray(), array_flip(['requestedSort', 'requestedPerPage', 'effectiveSort', 'valid', 'errors'])),
        ]);
    }
}
