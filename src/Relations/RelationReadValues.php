<?php

declare(strict_types=1);

namespace Laraloop\Relations;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use InvalidArgumentException;
use Laraloop\Http\ResourceAccess;
use Laraloop\Http\ResourceContext;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Reading\ResourceReadContext;
use Laraloop\Resources\Resource;
use Laraloop\Resources\ResourceConfiguration;

/** @internal One batch per component, preserving native relationship builders. */
final readonly class RelationReadValues
{
    /** @var BelongsTo<Model,Model>|BelongsToMany<Model,Model> */
    private BelongsTo|BelongsToMany $relationship;

    private ResourceConfiguration $target;

    /** @param class-string<resource> $resource */
    public function __construct(private string $name, string $resource, ?string $registration, private bool $many, private ResourceReadContext $context)
    {
        $model = new ($context->resource->resource->model());
        $relationship = Relation::noConstraints(fn () => method_exists($model, $name) ? $model->{$name}() : null);
        if (($many && (! $relationship instanceof BelongsToMany || $relationship instanceof MorphToMany)) || (! $many && (! $relationship instanceof BelongsTo || $relationship instanceof MorphTo))) {
            throw new InvalidArgumentException('Relation presentation requires the declared ordinary Eloquent relationship.');
        }
        $this->relationship = $relationship;
        $this->target = app(PanelRegistry::class)->resolveResource($context->panel->key(), $resource, $registration);
        if ($relationship->getRelated()::class !== $this->target->resource->model()) {
            throw new InvalidArgumentException('Relation presentation target model does not match its Resource.');
        }
    }

    /** @param list<Model> $records
     * @return list<array<string,mixed>|null> */
    public function prepare(array $records): array
    {
        if ($records === []) {
            return [];
        }
        $relation = $this->relationship;
        $allowed = app(ResourceAccess::class)->allows('viewAny', $this->target->resource->model());
        $memberships = [];
        if ($relation instanceof BelongsToMany) {
            $parentKeys = array_map(fn (Model $model) => $model->getAttribute($relation->getParentKeyName()), $records);
            foreach ($relation->newPivotStatement()->whereIn($relation->getForeignPivotKeyName(), $parentKeys)->get([$relation->getForeignPivotKeyName(), $relation->getRelatedPivotKeyName()]) as $pivot) {
                $memberships[(string) $pivot->{$relation->getForeignPivotKeyName()}][] = (string) $pivot->{$relation->getRelatedPivotKeyName()};
            }
            $keys = array_map(fn (Model $model) => $memberships[(string) $model->getAttribute($relation->getParentKeyName())] ?? [], $records);
            $ownerKey = $relation->getRelatedKeyName();
            $relation->whereIn($relation->getQualifiedForeignPivotKeyName(), $parentKeys);
        } else {
            $keys = array_map(fn (Model $model) => ($key = $model->getAttribute($relation->getForeignKeyName())) === null ? [] : [(string) $key], $records);
            $ownerKey = $relation->getOwnerKeyName();
            $relation->whereIn($relation->getQualifiedOwnerKeyName(), array_merge(...$keys));
        }
        $targets = collect();
        if ($allowed && array_merge(...$keys) !== []) {
            $this->target->applyQuery($relation->getQuery(), $this->context->request);
            $targets = $relation->get()->keyBy($ownerKey);
        }
        $result = [];
        foreach ($keys as $ids) {
            sort($ids, SORT_STRING);
            $items = array_map(fn (string $id) => $this->item($targets->get($id)), $ids);
            $result[] = $this->many ? ['items' => $items] : ($items[0] ?? null);
        }

        return $result;
    }

    /** @return array{label:string,url:?string} */
    private function item(?Model $record): array
    {
        if ($record === null) {
            return ['label' => __('laraloop::messages.record_unavailable'), 'url' => null];
        }

        return ['label' => $this->target->resource->recordTitle($record), 'url' => app(ResourceAccess::class)->allows('view', $record)
            ? app(ResourceContext::class)->url($this->context->panel, $this->target, 'show', $record) : null];
    }
}
