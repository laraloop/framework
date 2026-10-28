<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laraloop\Actions\ActionPresenter;
use Laraloop\Actions\Data\ActionData;
use Laraloop\Panels\Panel;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Relations\HasMany;
use Laraloop\Relations\RelationContext;
use Laraloop\Resources\ResourceConfiguration;

/** @internal Shared presentation for the requested record page, without loading tab datasets. */
final class ResourceRecordData
{
    public function __construct(private readonly ResourcePageData $pages, private readonly ResourceContext $context, private readonly ResourceAccess $access, private readonly PanelRegistry $panels, private readonly ActionPresenter $actions) {}

    /** @param array<string, HasMany> $relations
     * @return array<string, mixed> */
    public function forRecord(Panel $panel, ResourceConfiguration $config, Model $record, array $relations, ?string $active = null, ?RelationContext $origin = null): array
    {
        $tabs = [['key' => 'details', 'label' => __('Details'), 'url' => ($origin?->url('show', $record) ?? $this->context->url($panel, $config, 'show', $record))]];
        if (in_array(SoftDeletes::class, class_uses_recursive($record), true) && method_exists($record, 'trashed') && $record->trashed()) {
            $relations = [];
        }
        foreach ($relations as $relation) {
            $child = $this->panels->resolveResource($panel->key(), $relation->resourceClass(), $relation->registration());
            if ($this->access->allows('viewAny', $child->resource->model())) {
                $tabs[] = ['key' => 'relation:'.$relation->name, 'label' => $relation->getLabel(), 'url' => $this->context->url($panel, $config, 'relation', $record, relation: $relation->name)];
            }
        }

        return [
            ...$this->pages->forResource($panel, $config),
            'recordKey' => (string) $record->getRouteKey(),
            'recordNavigation' => ['items' => $tabs, 'activeKey' => $active === null ? 'details' : 'relation:'.$active],
            'links' => ['index' => $this->context->url($panel, $config, 'index'), ...($origin === null ? [] : ['back' => $origin->back()])],
            'actions' => ['header' => array_map(fn (ActionData $action) => $action->toArray(), $this->actions->forPage($origin?->definition->actionDefinitions($config) ?? $config->resource->actionDefinitions(), $panel, $config, 'detail', 'record', $record, $origin)), 'bulk' => []],
        ];
    }
}
