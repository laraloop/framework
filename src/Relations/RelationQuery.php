<?php

declare(strict_types=1);

namespace Laraloop\Relations;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany as EloquentHasMany;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Laraloop\Resources\ResourceConfiguration;

final class RelationQuery
{
    /** @return Builder<Model> */
    public function resolve(HasMany $definition, Model $parent, ResourceConfiguration $config, Request $request): Builder
    {
        $name = $definition->name;
        $relationship = method_exists($parent, $name) ? $parent->{$name}() : null;
        if (! $relationship instanceof EloquentHasMany || $relationship->getRelated()::class !== $config->resource->model()) {
            throw new InvalidArgumentException('Relation '.$name.' must be an Eloquent HasMany for '.$config->resource->model());
        }
        $query = $relationship->getQuery();
        $config->applyQuery($query, $request);
        $definition->applyQuery($query, $request);

        return $query;
    }
}
