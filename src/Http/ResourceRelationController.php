<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laraloop\Actions\ActionPresenter;
use Laraloop\Relations\RelationContext;
use Laraloop\Relations\RelationQuery;
use Laraloop\Tables\Query\TableQuery;

final class ResourceRelationController
{
    public function __construct(private readonly ResourceContext $context, private readonly ResourceRecordData $pages, private readonly RelationQuery $queries, private readonly ActionPresenter $actions) {}

    public function __invoke(Request $request): Response
    {
        $origin = RelationContext::resolve($request);
        $panel = $origin->panel;
        $config = $origin->parentResource;
        $record = $origin->parent;
        $relations = $config->resource->relationDefinitions();
        $relation = $origin->definition;
        $name = $relation->name;
        $child = $origin->resource;
        $definition = $relation->tableDefinition($child)->searchable([])->filters([]);
        $criteria = new TableQuery($definition, array_intersect_key($request->query(), array_flip(['page', 'per_page', 'sort'])));
        $actions = $relation->actionDefinitions($child);
        $table = null;
        if ($criteria->data->valid()) {
            $query = $this->queries->configured($origin->relationship, $relation, $child, $request);
            $criteria->apply($query);
            $records = $query->paginate($criteria->perPage, page: $criteria->page);
            $table = $definition->toData($records->items(), ['page' => $records->currentPage(), 'perPage' => $records->perPage(), 'total' => $records->total()]);
            foreach ($records->items() as $index => $item) {
                $table->rows[$index]->actions = $this->actions->forPage($actions, $panel, $child, 'index', 'record', $item, $origin);
            }
        }

        return Inertia::render('ResourceRelation', [
            ...$this->pages->forRecord($panel, $config, $record, $relations, $name),
            'relation' => ['key' => $name, 'label' => $relation->getLabel(), 'resourceKey' => $child->key(), 'actions' => array_map(fn ($action) => $action->toArray(), $this->actions->forPage($actions, $panel, $child, 'index', 'standalone', relation: $origin)), 'url' => $this->context->url($panel, $config, 'relation', $record, relation: $name)],
            'table' => $table?->toArray(), 'tableQuery' => array_intersect_key($criteria->data->toArray(), array_flip(['requestedSort', 'requestedPerPage', 'effectiveSort', 'valid', 'errors'])),
        ]);
    }
}
