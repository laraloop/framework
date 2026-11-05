<?php

declare(strict_types=1);

namespace Laraloop\Relations;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany as EloquentBelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany as EloquentHasMany;
use Illuminate\Database\Eloquent\Relations\HasOne as EloquentHasOne;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Laraloop\Resources\ResourceConfiguration;

final class RelationQuery
{
    /** @return EloquentHasMany<Model, Model>|EloquentBelongsToMany<Model, Model>|EloquentHasOne<Model, Model> */
    public function resolve(Related $definition, Model $parent, ResourceConfiguration $config, Request $request): EloquentHasMany|EloquentBelongsToMany|EloquentHasOne
    {
        return $this->configured($this->relationship($definition, $parent, $config), $definition, $config, $request);
    }

    /** @return EloquentHasMany<Model, Model>|EloquentBelongsToMany<Model, Model>|EloquentHasOne<Model, Model> */
    public function relationship(Related $definition, Model $parent, ResourceConfiguration $config): EloquentHasMany|EloquentBelongsToMany|EloquentHasOne
    {
        $name = $definition->name;
        $relationship = method_exists($parent, $name) ? $parent->{$name}() : null;
        $valid = match (true) {
            $definition instanceof HasMany => $relationship instanceof EloquentHasMany,
            $definition instanceof BelongsToMany => $relationship instanceof EloquentBelongsToMany && ! $relationship instanceof MorphToMany,
            $definition instanceof HasOne => $relationship instanceof EloquentHasOne
                && ! $relationship->isOneOfMany() && ! in_array(SoftDeletes::class, class_uses_recursive($relationship->getRelated()), true),
            default => false,
        };
        if (! $valid || $relationship->getRelated()::class !== $config->resource->model()) {
            throw new InvalidArgumentException('Relation '.$name.' must be an Eloquent '.($definition instanceof HasMany ? 'HasMany' : ($definition instanceof HasOne ? 'ordinary HasOne without SoftDeletes' : 'BelongsToMany')).' for '.$config->resource->model());
        }

        if ($parent->getConnection() !== $relationship->getRelated()->getConnection()) {
            throw new InvalidArgumentException('Related records must use the parent connection.');
        }

        return $relationship;
    }

    /** @param EloquentHasMany<Model, Model>|EloquentBelongsToMany<Model, Model>|EloquentHasOne<Model, Model> $relationship
     * @return EloquentHasMany<Model, Model>|EloquentBelongsToMany<Model, Model>|EloquentHasOne<Model, Model> */
    public function configured(EloquentHasMany|EloquentBelongsToMany|EloquentHasOne $relationship, Related $definition, ResourceConfiguration $config, Request $request): EloquentHasMany|EloquentBelongsToMany|EloquentHasOne
    {
        $relation = clone $relationship;
        $query = $relation->getQuery();
        $config->applyQuery($query, $request);
        $definition->applyQuery($query, $request);

        return $relation;
    }
}
