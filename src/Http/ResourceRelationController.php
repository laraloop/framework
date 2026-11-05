<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laraloop\Actions\Action;
use Laraloop\Actions\ActionPresenter;
use Laraloop\Reading\ResourceReadContext;
use Laraloop\Relations\BelongsToMany;
use Laraloop\Relations\HasMany;
use Laraloop\Relations\HasOne;
use Laraloop\Relations\RelationContext;
use Laraloop\Relations\RelationQuery;
use Laraloop\Tables\Query\TableQuery;

final class ResourceRelationController
{
    public function __construct(private readonly ResourceContext $context, private readonly ResourceRecordData $pages, private readonly RelationQuery $queries, private readonly ActionPresenter $actions) {}

    public function __invoke(Request $request): Response
    {
        $origin = RelationContext::resolve($request);
        if ($origin->definition instanceof HasOne) {
            return $this->hasOne($origin);
        }
        abort_unless($origin->definition instanceof HasMany || $origin->definition instanceof BelongsToMany, 404);
        $panel = $origin->panel;
        $config = $origin->parentResource;
        $record = $origin->parent;
        $relations = $config->resource->relationDefinitions();
        $relation = $origin->definition;
        $name = $relation->name;
        $child = $origin->resource;
        $definition = $relation->tableDefinition($child);
        $criteria = new TableQuery($definition, $request);
        foreach ($definition->getFilters() as $filter) {
            $filter->validateModel(new ($child->resource->model()));
        }
        $model = new ($child->resource->model());
        $standaloneActions = $definition->getStandaloneActions($model);
        $rowActions = $definition->getRowActions($model);
        $bulkActions = $definition->getBulkActions($model);
        $table = null;
        if ($criteria->data->valid()) {
            $query = $this->queries->configured($origin->relationship, $relation, $child, $request);
            $criteria->apply($query->getQuery());
            $records = $query->paginate($criteria->perPage, page: $criteria->page);
            $table = $definition->toData($records->items(), ['page' => $records->currentPage(), 'perPage' => $records->perPage(), 'total' => $records->total()], new ResourceReadContext($panel, $child, $request, 'table', $origin));
            if ($origin->isManyToMany() && ! isset(Action::forRelated($rowActions, $origin)[$table->rowAction ?? ''])) {
                $table->rowAction = null;
            }
            foreach ($records->items() as $index => $item) {
                $table->rows[$index]->actions = $this->actions->present($rowActions, $panel, $child, $item, $origin);
            }
        }

        return Inertia::render('ResourceRelation', [
            ...$this->pages->forRecord($panel, $config, $record, $config->resource->detail(), $relations, $name),
            'relation' => ['key' => $name, 'label' => $relation->getLabel(), 'resourceKey' => $child->key(), 'actions' => array_map(fn ($action) => $action->toArray(), $this->actions->present($standaloneActions, $panel, $child, relation: $origin)), 'bulkActions' => array_map(fn ($action) => $action->toArray(), $this->actions->present($bulkActions, $panel, $child, relation: $origin)), 'url' => $this->context->url($panel, $config, 'relation', $record, relation: $name)],
            'table' => $table?->toArray(), 'tableQuery' => $criteria->data->toArray(),
        ]);
    }

    private function hasOne(RelationContext $origin): Response
    {
        $definition = $origin->definition;
        assert($definition instanceof HasOne);
        $child = $origin->resource;
        $record = $this->queries->configured($origin->relationship, $definition, $child, $origin->request)->first();
        if ($record === null) {
            abort_if((clone $origin->relationship)->exists(), 404);
            $detail = null;
            $actions = $definition->getCreateActions(new ($child->resource->model()));
        } else {
            app(ResourceAccess::class)->authorize('view', $record);
            $detail = $definition->detailDefinition($child);
            $actions = $detail->getActions($record);
        }
        $actions = $this->actions->present($actions, $origin->panel, $child, $record, $origin);

        return Inertia::render('ResourceHasOne', [
            ...$this->pages->forRecord($origin->panel, $origin->parentResource, $origin->parent,
                $origin->parentResource->resource->detail(), $origin->parentResource->resource->relationDefinitions(), $definition->name),
            'relation' => [
                'key' => $definition->name, 'label' => $definition->getLabel(), 'resourceKey' => $child->key(),
                'url' => $origin->url('index'),
                'record' => $record === null ? null : ['key' => (string) $record->getRouteKey(), 'title' => $child->resource->recordTitle($record)],
                'detail' => $record === null ? null : $detail->toData($record, new ResourceReadContext($origin->panel, $child, $origin->request, 'detail', $origin))->toArray(),
                'actions' => array_map(fn ($action) => $action->toArray(), $actions),
            ],
        ]);
    }
}
