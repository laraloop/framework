<?php

declare(strict_types=1);

namespace Laraloop\Relations;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany as EloquentBelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany as EloquentHasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Laraloop\Resources\ResourceConfiguration;

final class RelationQuery
{
    /** @return EloquentHasMany<Model, Model>|EloquentBelongsToMany<Model, Model> */
    public function resolve(Related $definition, Model $parent, ResourceConfiguration $config, Request $request): EloquentHasMany|EloquentBelongsToMany
    {
        return $this->configured($this->relationship($definition, $parent, $config), $definition, $config, $request);
    }

    /** @return EloquentHasMany<Model, Model>|EloquentBelongsToMany<Model, Model> */
    public function relationship(Related $definition, Model $parent, ResourceConfiguration $config): EloquentHasMany|EloquentBelongsToMany
    {
        $name = $definition->name;
        $relationship = method_exists($parent, $name) ? $parent->{$name}() : null;
        if (! (($definition instanceof HasMany && $relationship instanceof EloquentHasMany) || ($definition instanceof BelongsToMany && $relationship instanceof EloquentBelongsToMany && ! $relationship instanceof MorphToMany)) || $relationship->getRelated()::class !== $config->resource->model()) {
            throw new InvalidArgumentException('Relation '.$name.' must be an Eloquent '.($definition instanceof HasMany ? 'HasMany' : 'BelongsToMany').' for '.$config->resource->model());
        }

        if ($parent->getConnection() !== $relationship->getRelated()->getConnection()) {
            throw new InvalidArgumentException('Related records must use the parent connection.');
        }

        return $relationship;
    }

    /** @param EloquentHasMany<Model, Model>|EloquentBelongsToMany<Model, Model> $relationship
     * @return EloquentHasMany<Model, Model>|EloquentBelongsToMany<Model, Model> */
    public function configured(EloquentHasMany|EloquentBelongsToMany $relationship, Related $definition, ResourceConfiguration $config, Request $request): EloquentHasMany|EloquentBelongsToMany
    {
        $relation = clone $relationship;
        $query = $relation->getQuery();
        $config->applyQuery($query, $request);
        $definition->applyQuery($query, $request);

        return $relation;
    }
}
