<?php

declare(strict_types=1);

namespace Laraloop\Actions;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Laraloop\Relations\RelationContext;

/** @internal Candidate scope shared by list, files and submission. */
final readonly class AttachCatalog
{
    public function __construct(public RelationContext $relation, public AttachAction $action) {}

    /** @return Builder<Model> */
    public function query(bool $excludeAttached = false): Builder
    {
        $context = $this->relation;
        $relationship = $context->relationship;
        abort_unless($relationship instanceof BelongsToMany, 404);
        $query = $context->resource->newQuery($context->request);
        $this->action->applyQuery($query, $context->request);
        if ($excludeAttached) {
            $query->whereNotIn($relationship->getQualifiedRelatedKeyName(), $relationship->newPivotQuery()->select($relationship->getRelatedPivotKeyName()));
        }

        return $query;
    }
}
